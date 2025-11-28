/* injector to load patch after page loads */
(function(){
  function loadScript(src){ var s = document.createElement('script'); s.src = src; s.defer = true; document.head.appendChild(s); }
  // try to load patch from assets/js/patch-cardapio-tamanhos.js
  loadScript('/assets/js/patch-cardapio-tamanhos.js');
})();