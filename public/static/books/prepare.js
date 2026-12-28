import {withBook} from "./pdf-loader.js";
const root = new URL('./', import.meta.url).href;
const tasksUrl = document.documentElement.dataset.basePath + '/api/book-tasks';
let ocr;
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
  const data = await response.arrayBuffer();
  await withBook(data, async pdf => {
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
  }).catch(async error => {
    if (['InvalidPDFException','PasswordException'].includes(error.name)) {
      await send({failed:1});
      throw Error('Cannot read this PDF. Check the file before reindexing.');
    }
    throw error;
  });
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
