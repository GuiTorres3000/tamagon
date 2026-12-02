import { useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import useTitulo from '../componentes/useTitulo.js';

export default function Termos() {
  useTitulo('Termos, privacidade e plágio');
  const local = useLocation();
  useEffect(() => { if (local.hash) document.getElementById(local.hash.slice(1))?.scrollIntoView(); }, [local.hash]);

  return (
    <article className="texto-longo">
      <h1>Termos, privacidade e plágio</h1>
      <p className="sub">Última atualização: 01/12/2026</p>

      <section id="termos">
        <h2>Termos de serviço</h2>
        <p>O Tamagon é um jogo web criado como projeto acadêmico. Ao criar uma conta, você concorda com as regras abaixo.</p>
        <ul>
          <li><strong>Uso.</strong> A conta é pessoal. Você é responsável pelo que acontece nela e por manter a senha em segredo.</li>
          <li><strong>Conduta.</strong> Não tente burlar o jogo, atacar o servidor, acessar contas de outras pessoas ou enviar conteúdo ofensivo.</li>
          <li><strong>Moedas e itens.</strong> São virtuais, sem valor em dinheiro e sem troca ou saque.</li>
          <li><strong>Disponibilidade.</strong> O serviço é oferecido como está e os dados de jogo podem ser reiniciados a qualquer momento.</li>
          <li><strong>Encerramento.</strong> Contas que violem estes termos podem ser suspensas. Você pode pedir a exclusão da sua conta quando quiser.</li>
        </ul>
      </section>

      <section id="privacidade">
        <h2>Política de privacidade (LGPD)</h2>
        <p>Tratamos seus dados conforme a Lei Geral de Proteção de Dados (Lei 13.709/2018), com o mínimo necessário para o jogo funcionar.</p>
        <div className="tabela-rolavel">
          <table>
            <thead><tr><th>Dado</th><th>Para que usamos</th><th>Base legal</th></tr></thead>
            <tbody>
              <tr><td>Nome e e-mail</td><td>Identificar a conta, recuperar a senha e responder ao Fale conosco</td><td>Execução do serviço e consentimento</td></tr>
              <tr><td>Senha</td><td>Guardada só como hash irreversível (bcrypt)</td><td>Execução do serviço</td></tr>
              <tr><td>Foto de perfil (opcional)</td><td>Exibir seu avatar. Fica salva em arquivo no servidor</td><td>Consentimento</td></tr>
              <tr><td>Progresso de jogo</td><td>Criaturas, moedas, itens e vitórias</td><td>Execução do serviço</td></tr>
              <tr><td>Conversas com as criaturas</td><td>Guardadas para a criatura lembrar do que vocês falaram (até 200 mensagens por criatura). Você apaga quando quiser em "Esquecer conversa"</td><td>Consentimento</td></tr>
              <tr><td>IP e registro de ações</td><td>Segurança e correção de erros (arquivo de log)</td><td>Legítimo interesse</td></tr>
              <tr><td>Cookie de sessão</td><td>Manter você conectado. Não é usado para rastreio nem publicidade</td><td>Execução do serviço</td></tr>
            </tbody>
          </table>
        </div>
        <h3>Compartilhamento</h3>
        <p>Não vendemos nem cedemos seus dados. Na conversa com a criatura, enviamos ao Google Gemini as últimas mensagens da conversa e os dados da criatura (apelido, espécie, nível, fome e energia), nunca seu nome, e-mail ou dados da conta. Por isso, não escreva dados pessoais no chat. As fontes vêm do Google Fonts, que pode registrar seu IP ao entregar os arquivos.</p>
        <h3>Seus direitos</h3>
        <p>Você pode pedir confirmação do tratamento, acesso, correção, anonimização, portabilidade, eliminação dos dados e revogação do consentimento (art. 18 da LGPD) pelo <Link to="/contato">Fale conosco</Link>. Respondemos em até 15 dias.</p>
        <h3>Retenção e segurança</h3>
        <p>Guardamos os dados enquanto a conta existir. Usamos senhas com hash, links de recuperação que expiram em 1 hora, proteção contra CSRF e limite de tentativas de login.</p>
        <h3>Menores de idade</h3>
        <p>Menores de 18 anos devem usar o Tamagon com ciência e autorização de um responsável.</p>
      </section>

      <section id="plagio">
        <h2>Política de plágio e originalidade</h2>
        <ul>
          <li><strong>Conteúdo do jogo.</strong> Nomes, textos, regras, mapas e as ilustrações das criaturas foram criados para este projeto e não reproduzem personagens de terceiros.</li>
          <li><strong>Conteúdo dos usuários.</strong> Apelidos e mensagens devem ser seus. Não publique texto copiado, marcas ou personagens protegidos. Conteúdo que viole isso pode ser removido.</li>
          <li><strong>Textos gerados por IA.</strong> As falas das criaturas no chat são geradas por IA, e a tela avisa quando são respostas prontas.</li>
          <li><strong>Denúncias.</strong> Se algo aqui copia uma obra sua, escreva pelo <Link to="/contato">Fale conosco</Link> com o link e a prova de autoria.</li>
        </ul>
        <h3>Créditos de terceiros</h3>
        <ul>
          <li>React, React Router e Vite (licença MIT); three.js (MIT), usado só para gerar as ilustrações das criaturas</li>
          <li>Fontes Nunito e Pixelify Sans (licença SIL OFL), via Google Fonts</li>
          <li>Google Gemini, como API para as falas das criaturas no chat</li>
        </ul>
      </section>
    </article>
  );
}
