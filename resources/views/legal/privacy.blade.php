@extends('layouts.legal')

@section('title', __('app.legal.privacy'))

@section('content')
    <p>
        Esta Política de Privacidade descreve como o kartos trata os dados pessoais de quem usa a plataforma,
        em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018) e com o Marco Civil da
        Internet (Lei nº 12.965/2014). Ao criar uma conta ou utilizar o sistema, você declara ter lido e
        compreendido este documento.
    </p>

    <h2>1. Quem é o controlador</h2>
    <p>
        O controlador dos dados pessoais tratados no kartos é a equipe responsável pela operação da
        plataforma.
    </p>

    <h2>2. Dados que coletamos</h2>
    <p>Coletamos apenas os dados necessários para operar o quadro de tarefas:</p>
    <ul>
        <li><strong>Cadastro:</strong> nome, e-mail, senha (armazenada apenas como hash criptográfico) e foto de perfil, quando enviada.</li>
        <li><strong>Conteúdo de trabalho:</strong> quadros, colunas, tarefas, descrições, checklists, comentários, menções, anexos, etiquetas, prioridades, tipos e sistemas que você cria ou compartilha.</li>
        <li><strong>Participação em quadros:</strong> integrantes, papéis, atribuições, movimentações e histórico de alterações das tarefas.</li>
        <li><strong>Dados técnicos:</strong> endereço IP, data e hora de acesso, navegador, identificadores de sessão e preferência de tema. Registramos também a decisão sobre notificações no navegador, quando você autoriza.</li>
    </ul>
    <p>
        Não coletamos dados sensíveis por padrão, e pedimos que eles não sejam inseridos em tarefas,
        comentários ou anexos.
    </p>

    <h2>3. Para que usamos os dados</h2>
    <ul>
        <li>autenticar o acesso e manter sua sessão segura;</li>
        <li>exibir e sincronizar os quadros e tarefas com os demais integrantes;</li>
        <li>enviar notificações sobre menções, atribuições, prazos e alterações relevantes;</li>
        <li>gerar relatórios e exportações solicitadas por você;</li>
        <li>prevenir fraudes, abusos e acessos não autorizados;</li>
        <li>cumprir obrigações legais e responder a solicitações de autoridades competentes.</li>
    </ul>

    <h2>4. Bases legais</h2>
    <p>
        Tratamos dados com base na execução do contrato e procedimentos preliminares (art. 7º, V), no
        cumprimento de obrigação legal ou regulatória (art. 7º, II), no legítimo interesse para segurança e
        prevenção de fraudes (art. 7º, IX) e no consentimento (art. 7º, I), quando aplicável, como nas
        notificações do navegador.
    </p>

    <h2>5. Compartilhamento</h2>
    <p>Não vendemos, alugamos nem cedemos seus dados para terceiros. O compartilhamento ocorre apenas com:</p>
    <ul>
        <li>integrantes dos quadros em que você participa, conforme as permissões definidas;</li>
        <li>provedores de infraestrutura necessários à operação (hospedagem, banco de dados, envio de e-mails e notificações), que atuam como operadores e seguem nossas instruções;</li>
        <li>autoridades públicas, quando houver determinação legal.</li>
    </ul>

    <h2>6. Cookies e armazenamento local</h2>
    <p>
        Utilizamos cookie de sessão para manter você autenticado e o armazenamento local do navegador para
        guardar sua preferência de tema claro ou escuro. Não utilizamos cookies de publicidade, rastreamento
        comportamental ou compartilhamento com redes sociais.
    </p>

    <h2>7. Por quanto tempo guardamos</h2>
    <p>
        Os dados de cadastro e o conteúdo dos quadros são mantidos enquanto sua conta estiver ativa e pelo
        prazo necessário ao cumprimento de obrigações legais. Registros de acesso são guardados pelo prazo
        mínimo de seis meses, conforme o art. 15 do Marco Civil da Internet. Após a exclusão da conta, os
        dados pessoais são eliminados ou anonimizados, ressalvadas as hipóteses de guarda obrigatória
        previstas em lei.
    </p>

    <h2>8. Segurança</h2>
    <p>
        Adotamos medidas técnicas e administrativas para proteger os dados, incluindo senhas armazenadas com
        hash, controle de acesso por quadro, sessões autenticadas e proteção contra acessos indevidos a
        anexos. Nenhum sistema é imune a incidentes; caso ocorra incidente relevante, comunicaremos os
        titulares e a Autoridade Nacional de Proteção de Dados nos prazos legais.
    </p>

    <h2>9. Seus direitos</h2>
    <p>Você pode solicitar, a qualquer momento:</p>
    <ul>
        <li>confirmação da existência de tratamento e acesso aos dados;</li>
        <li>correção de dados incompletos, inexatos ou desatualizados;</li>
        <li>anonimização, bloqueio ou eliminação de dados desnecessários ou excessivos;</li>
        <li>portabilidade, quando aplicável;</li>
        <li>eliminação dos dados tratados com consentimento;</li>
        <li>informação sobre compartilhamentos e sobre a possibilidade de não fornecer consentimento;</li>
        <li>revogação do consentimento, a qualquer momento.</li>
    </ul>
    <p>
        Alguns dados podem ser editados diretamente no perfil ou nos quadros. Para os demais pedidos, escreva
        para o canal de privacidade. Responderemos dentro dos prazos legais e poderemos solicitar confirmação
        de identidade para proteger sua conta.
    </p>

    <h2>10. Alterações desta política</h2>
    <p>
        Podemos atualizar esta política para refletir mudanças no sistema ou na legislação. A data de última
        atualização será sempre exibida no topo. Mudanças relevantes serão comunicadas no próprio sistema.
    </p>

    {{-- Oculto temporariamente a pedido; reative quando o canal de privacidade estiver definido.
    <h2>11. Contato</h2>
    <p>
        Para exercer seus direitos ou esclarecer dúvidas sobre o tratamento de dados, contate o canal de
        privacidade:
        <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.
    </p>
    --}}
@endsection
