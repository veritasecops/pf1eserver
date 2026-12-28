const root = new URL('./', import.meta.url).href;

export async function withBook(data, useBook) {
  const pdf = await import(root + 'pdf.min.mjs');
  pdf.GlobalWorkerOptions.workerSrc = root + 'pdf.worker.min.mjs';
  const task = pdf.getDocument({data, cMapUrl:root+'cmaps/', cMapPacked:true,
    standardFontDataUrl:root+'standard_fonts/', wasmUrl:root+'wasm/', iccUrl:root+'iccs/',
    isEvalSupported:false, enableXfa:false});
  try {
    return await useBook(await task.promise);
  } finally {
    // The loading task owns the PDF.js worker, including when opening fails.
    await task.destroy();
  }
}
