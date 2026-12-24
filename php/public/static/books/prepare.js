const root = new URL('./', import.meta.url).href;
const tasksUrl = document.documentElement.dataset.basePath + '/api/book-tasks';
let engine, ocr;
async function pdfEngine() {
  if (!engine) {
    engine = await import(root + 'pdf.min.mjs');
    engine.GlobalWorkerOptions.workerSrc = root + 'pdf.worker.min.mjs';
  }
  return engine;
}
async function openBook(data) {
  const pdf = await pdfEngine();
  return pdf.getDocument({data, cMapUrl:root+'cmaps/', cMapPacked:true,
    standardFontDataUrl:root+'standard_fonts/', wasmUrl:root+'wasm/', iccUrl:root+'iccs/',
    isEvalSupported:false, enableXfa:false}).promise;
}
for (const form of document.querySelectorAll('[data-rulebook-upload]')) {
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const status = form.querySelector('[data-rulebook-file-status]');
    status.textContent = 'Checking PDF…';
    try {
      const file = form.elements.pdf.files[0];
      const book = await openBook(await file.arrayBuffer());
      if (!book.numPages) throw Error();
      await book.getPage(1);
      await book.destroy();
      if (form.elements.pdf.files[0] === file) HTMLFormElement.prototype.submit.call(form);
    } catch { status.textContent = 'Choose a readable PDF without password protection.'; }
  });
}
async function recognize(canvas) {
  if (!ocr) {
    await new Promise((resolve,reject) => {
      const script = document.createElement('script');
      script.src = root+'tesseract.min.js';
      script.onload = resolve; script.onerror = reject; document.head.append(script);
    });
    ocr = await window.Tesseract.createWorker('eng',1,{workerPath:root+'worker.min.js',
      corePath:root+'tesseract-core-lstm.wasm.js', langPath:root, workerBlobURL:false});
  }
  return (await ocr.recognize(canvas)).data.text;
}
async function prepare(job, csrf, status) {
  const url = tasksUrl+'/'+job.book_id;
  const send = async values => {
    const form = new FormData();
    for (const [key,value] of Object.entries({csrf,generation:job.generation,...values})) form.append(key,value);
    const response = await fetch(url,{method:'POST',body:form});
    if (!response.ok || response.redirected) throw Error('Reload to resume.');
  };
  const response = await fetch(url);
  if (!response.ok || response.redirected) throw Error('Sign in again to resume.');
  let pdf;
  try { pdf = await openBook(await response.arrayBuffer()); }
  catch { await send({failed:1}); throw Error('Cannot read this PDF. Check the file before reindexing.'); }
  try {
    for (let page=Number(job.completed_pages)+1;page<=pdf.numPages;page++) {
      status.textContent = 'Preparing page '+page+' of '+pdf.numPages+'. Keep this tab open.';
      const sheet = await pdf.getPage(page);
      const size = sheet.getViewport({scale:1});
      const viewport = sheet.getViewport({scale:1800/Math.max(size.width,size.height)});
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(viewport.width); canvas.height = Math.round(viewport.height);
      await sheet.render({canvas, canvasContext:canvas.getContext('2d'),viewport}).promise;
      let text='',method='native';
      try {
        const content = await sheet.getTextContent();
        text = content.items.map(item=>(item.str||'')+(item.hasEOL?'\n':' ')).join('');
        if (Number(job.force_ocr) || text.replace(/[^\p{L}]/gu,'').length < 20) {
          text = await recognize(canvas);
          method = text.trim() ? 'ocr':'blank';
        }
      } catch { method='failed'; }
      const image = await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.92));
      await send({page,total:pdf.numPages,image,text:text.slice(0,16000),method});
      sheet.cleanup();
    }
  } finally { await pdf.destroy(); }
}
async function processQueue() {
  const response = await fetch(tasksUrl);
  if (!response.ok || response.redirected) return;
  const {jobs,csrf} = await response.json();
  if (!jobs.length) return;
  const status = document.createElement('p');
  status.className='notice'; status.setAttribute('role','status');
  (document.querySelector('main')||document.body).prepend(status);
  try {
    for (const job of jobs) await prepare(job,csrf,status);
    location.reload();
  } catch (error) { status.textContent = 'Processing stopped. '+error.message; }
  finally { if (ocr) await ocr.terminate(); }
}
processQueue();
