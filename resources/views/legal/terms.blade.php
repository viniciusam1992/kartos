@extends('layouts.legal')

@section('title', __('app.legal.terms'))

@section('content')
    <p>
        Estes Termos de Serviço regulam o acesso e o uso do kartos, sistema de gestão de tarefas em quadros.
        Leia com atenção antes de criar sua conta.
    </p>

    <h2>1. Aceitação</h2>
    <p>
        Ao criar uma conta, acessar ou utilizar o kartos, você concorda com estes Termos e com a
        <a href="{{ route('legal.privacy') }}">Política de Privacidade</a>. Se não concordar com alguma
        condição, não utilize a plataforma.
    </p>

    <h2>2. Cadastro e conta</h2>
    <ul>
        <li>você deve fornecer informações verdadeiras, completas e atualizadas;</li>
        <li>a conta é pessoal e intransferível, e você é responsável por manter a senha em sigilo e por todas as atividades realizadas nela;</li>
        <li>o uso é destinado a maiores de 18 anos ou emancipados; menores devem ser representados por responsável legal;</li>
        <li>comunique imediatamente qualquer uso não autorizado pelo canal de contato.</li>
    </ul>

    <h2>3. Como a plataforma funciona</h2>
    <p>
        O kartos é um sistema de gestão de tarefas em quadros. Cada usuário cria e administra os próprios
        quadros, define colunas, convida integrantes e atribui papéis e permissões. Não existe administrador
        universal da plataforma: o controle de cada quadro pertence a quem o criou e aos administradores por
        ele definidos.
    </p>

    <h2>4. Conteúdo e responsabilidade</h2>
    <ul>
        <li>o conteúdo que você insere (tarefas, comentários, anexos, imagens e links) permanece seu;</li>
        <li>você concede ao kartos uma licença limitada para armazenar, processar e exibir esse conteúdo apenas para operar o serviço;</li>
        <li>você é responsável por ter direito sobre o conteúdo enviado e por não violar direitos de terceiros;</li>
        <li>anexos são de responsabilidade de quem os envia; recomendamos não armazenar dados sensíveis sem necessidade.</li>
    </ul>

    <h2>5. Uso aceitável</h2>
    <p>É proibido:</p>
    <ul>
        <li>usar a plataforma para atividades ilícitas ou que violem direitos de terceiros;</li>
        <li>enviar malware, código malicioso ou conteúdo que comprometa a segurança do sistema;</li>
        <li>tentar acessar quadros, contas, dados ou anexos sem autorização;</li>
        <li>burlar permissões, limites técnicos ou mecanismos de autenticação;</li>
        <li>sobrecarregar a infraestrutura, automatizar acessos de forma abusiva ou prejudicar outros usuários;</li>
        <li>praticar assédio, discriminação ou publicar conteúdo ofensivo.</li>
    </ul>
    <p>
        O descumprimento pode levar à suspensão ou ao encerramento da conta, sem prejuízo das medidas legais
        cabíveis.
    </p>

    <h2>6. Propriedade intelectual</h2>
    <p>
        O software, a marca, o layout e os elementos visuais do kartos pertencem aos seus titulares. Estes
        Termos não transferem nenhum direito de propriedade intelectual sobre a plataforma, apenas autorizam
        o uso conforme descrito.
    </p>

    <h2>7. Disponibilidade e limitações</h2>
    <p>
        Buscamos manter o serviço disponível e seguro, mas ele é fornecido no estado em que se encontra,
        sujeito a manutenções, atualizações e falhas de infraestrutura. Não garantimos operação ininterrupta
        ou livre de erros. Na máxima extensão permitida pela lei, não respondemos por lucros cessantes, perda
        de oportunidades ou danos indiretos decorrentes do uso ou da indisponibilidade.
    </p>
    <p>
        Faça backup dos conteúdos importantes. Exportações e relatórios são gerados a partir dos dados
        existentes no momento da solicitação.
    </p>

    <h2>8. Encerramento</h2>
    <p>
        Você pode deixar de usar a plataforma a qualquer momento e solicitar a exclusão da conta pelo canal
        de contato. Podemos suspender ou encerrar contas que violem estes Termos, a lei ou coloquem outros
        usuários em risco.
    </p>

    <h2>9. Alterações destes termos</h2>
    <p>
        Podemos atualizar estes Termos. A versão vigente é sempre a publicada nesta página, com a data de
        última atualização. O uso contínuo após alterações relevantes representa concordância com a nova
        versão.
    </p>

    <h2>10. Legislação e foro</h2>
    <p>
        Estes Termos são regidos pelas leis brasileiras. Eventuais conflitos serão resolvidos no foro da
        comarca do domicílio do usuário, quando aplicável a relação de consumo, ou no foro eleito pelos
        titulares da plataforma nos demais casos.
    </p>

    {{-- Oculto temporariamente a pedido; reative quando o canal de contato estiver definido.
    <h2>11. Contato</h2>
    <p>
        Dúvidas sobre estes Termos podem ser enviadas para
        <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a>.
    </p>
    --}}
@endsection
