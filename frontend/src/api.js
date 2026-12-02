// Cliente da API PHP. A pasta do site vem do index.php, então funciona na raiz ou numa subpasta.
const pastaDoSite = document.querySelector('meta[name="pasta-do-site"]')?.content || '/';
let tokenCsrf = '';

export const PASTA_DO_SITE = pastaDoSite;
export const caminhoNoSite = (caminho) => pastaDoSite + caminho.replace(/^\//, '');
export const definirTokenCsrf = (token) => { tokenCsrf = token; };

// Sem corpo = GET. Com corpo (objeto) ou formulário (FormData, para upload) = POST com o token CSRF.
export async function api(controller, comando, { corpo, formulario, parametros } = {}) {
  const url = new URL(caminhoNoSite(`MVC/Controller/${controller}Controller.class.php`), window.location.origin);
  url.searchParams.set('command', comando);
  Object.entries(parametros || {}).forEach(([nome, valor]) => url.searchParams.set(nome, valor));

  const ehEscrita = corpo !== undefined || formulario !== undefined;
  const opcoes = { method: ehEscrita ? 'POST' : 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' } };
  if (ehEscrita) {
    opcoes.headers['X-CSRF-Token'] = tokenCsrf;
    if (formulario) {
      opcoes.body = formulario;
    } else {
      opcoes.headers['Content-Type'] = 'application/json';
      opcoes.body = JSON.stringify(corpo);
    }
  }

  let resposta;
  let dados;
  try {
    resposta = await fetch(url, opcoes);
    dados = await resposta.json();
  } catch {
    throw Object.assign(new Error('Sem conexão com o servidor. Tente de novo.'), { status: 0, campos: {} });
  }
  if (!resposta.ok || dados.ok === false) {
    throw Object.assign(new Error(dados.erro || 'Algo deu errado.'), { status: resposta.status, campos: dados.erros || {} });
  }
  return dados;
}
