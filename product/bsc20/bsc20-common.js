/* BSC-20 size pages: reuse common top content from series index */
(() => {
  const sizePages = new Set([
    '/product/bsc20/ss.html',
    '/product/bsc20/yoko.html',
    '/product/bsc20/s.html',
    '/product/bsc20/m.html'
  ]);

  if (!sizePages.has(location.pathname)) return;

  const renderCommonSections = async () => {
    const sizeCompare = document.getElementById('size-compare');
    const productSection = sizeCompare?.closest('section.section');
    if (!productSection) return;

    try {
      const response = await fetch('/product/bsc20/', { cache: 'no-cache' });
      if (!response.ok) throw new Error(`${response.status} ${response.statusText}`);

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');

      // シリーズTOPのヒーロー・訴求画像とブランド紹介だけを再利用する。
      const visualSection = doc.getElementById('bsc20-visuals');
      const brandSection = doc.getElementById('brand');

      if (!visualSection || !brandSection) {
        throw new Error('BSC-20 common sections not found');
      }

      const fragment = document.createDocumentFragment();
      fragment.append(
        document.importNode(visualSection, true),
        document.importNode(brandSection, true)
      );

      productSection.after(fragment);
    } catch (error) {
      console.error('BSC-20 common content include failed:', error);
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderCommonSections, { once: true });
  } else {
    renderCommonSections();
  }
})();
