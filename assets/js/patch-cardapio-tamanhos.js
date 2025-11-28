// patch-cardapio-tamanhos.js  -- substitua/integre no seu cardapio.js
(async function loadTamanhosAndRender() {
  const endpoint = '/config/cardapio_data.php'; // ajuste se necessário
  const debug = true;

  function log(...args) { if (debug) console.log('[CARDAPIO]', ...args); }

  function getTamanhosFromPayload(payload) {
    if (!payload) return null;
    if (Array.isArray(payload)) return payload;
    if (Array.isArray(payload.tamanhos)) return payload.tamanhos;
    if (Array.isArray(payload.sizes)) return payload.sizes;
    if (payload.data && Array.isArray(payload.data.tamanhos)) return payload.data.tamanhos;
    if (payload.tamanhos && typeof payload.tamanhos === 'object' && Array.isArray(payload.tamanhos)) return payload.tamanhos;
    return null;
  }

  function createSizeNode(tamanho) {
    const wrapper = document.createElement('div');
    wrapper.className = 'size-option';
    wrapper.dataset.id = tamanho.id ?? '';
    wrapper.dataset.nome = tamanho.nome ?? '';
    wrapper.style.cursor = 'pointer';
    wrapper.tabIndex = 0;

    const title = document.createElement('div');
    title.className = 'size-name';
    title.textContent = tamanho.nome ?? 'Sem nome';

    const desc = document.createElement('div');
    desc.className = 'size-desc';
    if (tamanho.fatias) desc.textContent = `${tamanho.fatias} fatias`;
    if (tamanho.descricao) desc.textContent += (desc.textContent ? ' • ' : '') + tamanho.descricao;

    const price = document.createElement('div');
    price.className = 'size-price';
    const preco = tamanho.preco || tamanho.preco_media || tamanho.preco_grande || tamanho.preco_pequena;
    price.textContent = preco ? `R$ ${Number(preco).toFixed(2)}` : '';

    wrapper.appendChild(title);
    wrapper.appendChild(desc);
    wrapper.appendChild(price);

    return wrapper;
  }

  function clearChildren(el) {
    while (el.firstChild) el.removeChild(el.firstChild);
  }

  function setSelectedOption(container, node) {
    container.querySelectorAll('.size-option.selected').forEach(n => n.classList.remove('selected'));
    node.classList.add('selected');
  }

  const container = document.querySelector('.size-options');
  const btnContinuar = document.getElementById('btn-next-sabores');

  if (!container) {
    console.error('[CARDAPIO] Elemento .size-options não encontrado no DOM.');
    return;
  }
  if (!btnContinuar) log('[CARDAPIO] botão Continuar não encontrado (btn-next-sabores).');

  if (btnContinuar) btnContinuar.disabled = true;
  clearChildren(container);
  const loadingNode = document.createElement('div');
  loadingNode.className = 'size-loading';
  loadingNode.textContent = 'Carregando tamanhos...';
  container.appendChild(loadingNode);

  try {
    const resp = await fetch(endpoint, {cache: 'no-store'});
    if (!resp.ok) {
      const txt = await resp.text().catch(()=>null);
      throw new Error(`Fetch HTTP ${resp.status} - ${resp.statusText} - resposta:${txt}`);
    }
    const json = await resp.json().catch(async () => {
      const txt = await resp.text().catch(()=>null);
      throw new Error('Resposta não é JSON válido: ' + txt);
    });

    log('payload bruto:', json);
    const tamanhos = getTamanhosFromPayload(json);

    clearChildren(container);

    if (!tamanhos || tamanhos.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'size-empty';
      empty.textContent = 'Nenhum tamanho disponível no momento.';
      container.appendChild(empty);
      console.warn('[CARDAPIO] Nenhum tamanho retornado pelo endpoint.');
      return;
    }

    tamanhos.forEach(t => {
      const node = createSizeNode(t);
      node.addEventListener('click', () => {
        setSelectedOption(container, node);
        if (btnContinuar) btnContinuar.disabled = false;
        window.cardapioSelectedSize = { id: t.id, nome: t.nome, raw: t };
        log('tamanho selecionado', window.cardapioSelectedSize);
      });
      node.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { node.click(); e.preventDefault(); }
      });
      container.appendChild(node);
    });

    log('Tamanhos renderizados:', tamanhos.length);
  } catch (err) {
    clearChildren(container);
    const errNode = document.createElement('div');
    errNode.className = 'size-error';
    errNode.textContent = 'Erro ao carregar tamanhos. Veja console para detalhes.';
    container.appendChild(errNode);
    console.error('[CARDAPIO] Falha ao carregar tamanhos:', err);
  }
})();
