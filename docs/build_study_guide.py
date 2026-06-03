from __future__ import annotations

from datetime import date
from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor


BASE_DIR = Path("/Users/user/Documents/ISEL/SMI/Trabalhos/Fase3/smi-projeto-final")
OUTPUT_DIR = BASE_DIR / "docs"
OUTPUT_DOCX = OUTPUT_DIR / "guia-tecnico-estudo-smi.docx"


def set_cell_text(cell, text, bold=False):
    cell.text = ""
    paragraph = cell.paragraphs[0]
    run = paragraph.add_run(text)
    run.bold = bold
    paragraph.paragraph_format.space_after = Pt(0)


def shade_cell(cell, fill):
    cell_properties = cell._tc.get_or_add_tcPr()
    shading = OxmlElement("w:shd")
    shading.set(qn("w:fill"), fill)
    cell_properties.append(shading)


def set_document_language(doc: Document, lang: str = "pt-PT"):
    styles = doc.styles

    for style in styles:
        if style.type not in (WD_STYLE_TYPE.PARAGRAPH, WD_STYLE_TYPE.CHARACTER, WD_STYLE_TYPE.TABLE):
            continue

        try:
            style_element = style.element
            rpr = style_element.get_or_add_rPr()
            lang_element = rpr.find(qn("w:lang"))

            if lang_element is None:
                lang_element = OxmlElement("w:lang")
                rpr.append(lang_element)

            lang_element.set(qn("w:val"), lang)
            lang_element.set(qn("w:eastAsia"), lang)
            lang_element.set(qn("w:bidi"), lang)
        except Exception:
            pass


def configure_page(section):
    section.top_margin = Cm(2.2)
    section.bottom_margin = Cm(2.2)
    section.left_margin = Cm(2.4)
    section.right_margin = Cm(2.2)


def configure_styles(doc: Document):
    normal = doc.styles["Normal"]
    normal.font.name = "Aptos"
    normal.font.size = Pt(11)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.15

    for style_name, size in [
        ("Title", 22),
        ("Heading 1", 16),
        ("Heading 2", 13),
        ("Heading 3", 11),
    ]:
        style = doc.styles[style_name]
        style.font.name = "Aptos"
        style.font.size = Pt(size)
        style.font.bold = True

    if "CodeBlock" not in doc.styles:
        code_style = doc.styles.add_style("CodeBlock", WD_STYLE_TYPE.PARAGRAPH)
        code_style.base_style = doc.styles["Normal"]
        code_style.font.name = "Consolas"
        code_style.font.size = Pt(9.5)
        code_style.paragraph_format.left_indent = Cm(0.5)
        code_style.paragraph_format.space_after = Pt(4)


def add_title_page(doc: Document):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("Sistema de Gestão de Conteúdos Musicais")
    r.bold = True
    r.font.size = Pt(24)
    r.font.color.rgb = RGBColor(22, 29, 43)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("Guia técnico de estudo do projeto")
    r.font.size = Pt(18)
    r.font.color.rgb = RGBColor(56, 68, 92)

    doc.add_paragraph("")

    info = [
        "Unidade Curricular: Sistemas Multimédia Interativos",
        "Ano letivo: 2025/2026",
        "Aplicação analisada: smi-projeto-final",
        "Objetivo do documento: explicar, ao nível de implementação, o funcionamento do projeto e a forma como os vários módulos se interligam.",
        "Data: 2 de junho de 2026",
    ]

    for line in info:
        p = doc.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.add_run(line)

    doc.add_page_break()


def add_heading(doc: Document, text: str, level: int):
    doc.add_heading(text, level=level)


def add_paragraph(doc: Document, text: str, bold_prefix: str | None = None):
    p = doc.add_paragraph()
    if bold_prefix and text.startswith(bold_prefix):
        prefix_run = p.add_run(bold_prefix)
        prefix_run.bold = True
        remainder = text[len(bold_prefix):]
        p.add_run(remainder)
    else:
        p.add_run(text)


def add_code_paragraph(doc: Document, text: str):
    p = doc.add_paragraph(style="CodeBlock")
    p.add_run(text)


def add_two_col_table(doc: Document, title: str, rows: list[tuple[str, str]]):
    add_paragraph(doc, title)
    table = doc.add_table(rows=1, cols=2)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.style = "Table Grid"
    table.autofit = True

    headers = ["Elemento", "Descrição"]
    for idx, header in enumerate(headers):
        cell = table.rows[0].cells[idx]
        set_cell_text(cell, header, bold=True)
        shade_cell(cell, "D9E2F3")

    for left, right in rows:
        row = table.add_row().cells
        set_cell_text(row[0], left)
        set_cell_text(row[1], right)

    doc.add_paragraph("")


def build_document():
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    doc = Document()
    configure_page(doc.sections[0])
    configure_styles(doc)
    set_document_language(doc)
    add_title_page(doc)

    add_heading(doc, "1. Introdução", 1)
    add_paragraph(
        doc,
        "O presente documento tem como objetivo explicar, de forma aprofundada e sequencial, o funcionamento do projeto desenvolvido no diretório smi-projeto-final, permitindo compreender não apenas o que cada ficheiro faz isoladamente, mas sobretudo a forma como a aplicação se encontra organizada e como os diferentes módulos se articulam durante a execução de cada fluxo funcional."
    )
    add_paragraph(
        doc,
        "A necessidade deste guia surge do facto de um projeto deste tipo, mesmo sendo relativamente compacto, envolver várias camadas de responsabilidade, nomeadamente a apresentação das páginas, o processamento dos pedidos HTTP, a validação dos dados, a persistência em base de dados, a gestão de sessão e o controlo de permissões, pelo que uma leitura direta do código, sem um mapa prévio, se pode tornar pouco intuitiva."
    )
    add_paragraph(
        doc,
        "Ao longo das secções seguintes será descrita a arquitetura global, o modelo de dados, o papel dos ficheiros de apoio, o funcionamento do registo, da ativação de conta, do login, do catálogo, do detalhe das músicas, do upload de conteúdos, da remoção de conteúdos e da validação HTML5 e no servidor. Para além disso, será apresentada uma proposta de ordem de leitura do código, com o intuito de facilitar o estudo autónomo do projeto."
    )

    add_heading(doc, "2. Visão global da aplicação", 1)
    add_paragraph(
        doc,
        "A aplicação implementada corresponde a um Sistema de Gestão de Conteúdos, abreviado SGC, orientado para conteúdos musicais. O sistema permite registar utilizadores, ativar contas por correio eletrónico, autenticar sessões, pesquisar músicas, visualizar conteúdos públicos ou privados, adicionar novas músicas com ficheiros multimédia, consultar os conteúdos enviados pela conta autenticada e remover conteúdos previamente publicados."
    )
    add_paragraph(
        doc,
        "Em termos práticos, a aplicação encontra-se estruturada segundo uma organização típica das aulas de Sistemas Multimédia Interativos, na qual a lógica é distribuída entre ficheiros de apresentação, como os formulários e páginas HTML geradas em PHP, ficheiros de processamento, identificados pelo prefixo process, e uma pequena biblioteca local, concentrada em Lib/db.php e Lib/lib.php, responsável por serviços comuns como a ligação à base de dados, os redirecionamentos, a autenticação e o controlo de acesso."
    )
    add_paragraph(
        doc,
        "O modelo de execução é o habitual em PHP procedural. Cada pedido HTTP invoca diretamente um ficheiro específico, esse ficheiro inclui as dependências de que necessita, executa a lógica correspondente ao pedido, comunica com a base de dados quando necessário e, por fim, produz HTML de saída ou redireciona o navegador para outra página."
    )

    add_two_col_table(
        doc,
        "Os principais pontos de entrada da aplicação são os seguintes:",
        [
            ("formRegisto.php", "Apresenta o formulário de registo de utilizadores."),
            ("processFormRegisto.php", "Processa o registo, valida os dados, cria a conta e envia o email de ativação."),
            ("ativarConta.php", "Ativa a conta através do token enviado por email."),
            ("formLogin.php", "Apresenta o formulário de autenticação."),
            ("processFormLogin.php", "Valida as credenciais e inicia a sessão."),
            ("index.php", "Apresenta o catálogo principal e a pesquisa."),
            ("songDetails.php", "Mostra o detalhe de uma música individual."),
            ("formUploadSong.php", "Apresenta o formulário para adicionar novo conteúdo."),
            ("processUploadSong.php", "Processa o upload, grava ficheiros e insere o conteúdo na base de dados."),
            ("myContents.php", "Apresenta os conteúdos enviados pelo utilizador autenticado."),
            ("processDeleteSong.php", "Remove um conteúdo e os respetivos ficheiros associados."),
            ("logout.php", "Termina a sessão do utilizador autenticado."),
        ],
    )

    add_heading(doc, "3. Ordem recomendada para estudar o código", 1)
    add_paragraph(
        doc,
        "A melhor forma de compreender o projeto consiste em lê-lo de fora para dentro. Em primeiro lugar, devem ser analisados os ficheiros Lib/db.php e Lib/lib.php, uma vez que concentram o comportamento transversal a praticamente todos os fluxos. De seguida, deve ser observado o ficheiro vars.php, dado que nele se encontram as regras de validação partilhadas pelo cliente e pelo servidor. Só depois faz sentido entrar nas páginas concretas, começando pelo registo e pelo login, passando depois ao catálogo, ao detalhe, ao upload e à remoção."
    )
    add_two_col_table(
        doc,
        "A ordem de leitura recomendada é a seguinte:",
        [
            ("1.º", "Lib/db.php, para perceber a ligação à base de dados e a leitura da configuração XML."),
            ("2.º", "Lib/lib.php, para compreender redirecionamentos, sessão, autenticação e permissões."),
            ("3.º", "vars.php, para perceber as regras de validação HTML5 e de servidor."),
            ("4.º", "formRegisto.php, captchaImage.php, processFormRegisto.php e ativarConta.php."),
            ("5.º", "formLogin.php e processFormLogin.php."),
            ("6.º", "index.php e songDetails.php."),
            ("7.º", "formUploadSong.php e processUploadSong.php."),
            ("8.º", "myContents.php e processDeleteSong.php."),
            ("9.º", "schema.sql, para consolidar a leitura do modelo relacional."),
        ],
    )

    add_heading(doc, "4. Estrutura de suporte: configuração, base de dados e biblioteca comum", 1)
    add_heading(doc, "4.1. Ligação à base de dados", 2)
    add_paragraph(
        doc,
        "O ficheiro Lib/db.php é responsável por encapsular a ligação MySQL. A constante ConfigFile aponta para o ficheiro XML de configuração, localizado em Config/.htconfig.xml, a partir do qual são lidos o nome do servidor, o utilizador, a password e o nome da base de dados. A função loadConfigurationDataBase carrega esse XML para uma estrutura SimpleXML, enquanto dbConnect cria a ligação mysqli e dbDisconnect a fecha. Deste modo, cada página não precisa de conhecer o detalhe da configuração, limitando-se a invocar dbConnect e, posteriormente, a selecionar a base de dados ativa."
    )
    add_code_paragraph(doc, 'ConfigFile -> $_SERVER["CONTEXT_DOCUMENT_ROOT"] . "/Config/.htconfig.xml"')
    add_code_paragraph(doc, "Funções centrais: loadConfigurationDataBase, dbConnect, dbDisconnect, dbGetLastError")

    add_heading(doc, "4.2. Biblioteca de apoio transversal", 2)
    add_paragraph(
        doc,
        "O ficheiro Lib/lib.php funciona como núcleo utilitário da aplicação. É neste ficheiro que se encontram mecanismos de redirecionamento, funções auxiliares para iniciar a sessão apenas quando necessário, autenticação de credenciais, obtenção do papel do utilizador, verificação do estado de login e imposição de permissões em páginas protegidas. Na prática, quase todos os outros ficheiros incluem Lib/lib.php logo no início, precisamente porque dependem de uma ou mais destas funções."
    )
    add_two_col_table(
        doc,
        "As funções mais relevantes de Lib/lib.php são as seguintes:",
        [
            ("redirectToPage", "Gera uma página intermédia com mensagem e redirecionamento automático."),
            ("redirectToLastPage", "Reencaminha o utilizador para a página anterior, também com mensagem."),
            ("getAppBaseUrl", "Calcula o URL base da aplicação a partir do pedido atual, evitando endereços hardcoded."),
            ("startSessionIfNeeded", "Abre a sessão apenas se esta ainda não estiver ativa."),
            ("isValid", "Confirma se as credenciais de autenticação são válidas."),
            ("existUserField", "Verifica se já existe um username, email ou token."),
            ("getRole", "Obtém o papel associado a um utilizador."),
            ("getEmail", "Obtém o email de um utilizador através do seu identificador."),
            ("isAuthenticated", "Confirma se a sessão contém um utilizador autenticado."),
            ("requireAuthenticationForCurrentPage", "Bloqueia o acesso a páginas privadas quando não existe sessão."),
            ("getAuthenticatedUserId", "Obtém o idUser da sessão atual."),
            ("getAuthenticatedUserRole", "Obtém o role da sessão atual."),
            ("userHasRole", "Verifica se o role da sessão pertence a um conjunto permitido."),
            ("canCurrentUserManageContents", "Determina se o utilizador pode publicar e gerir conteúdos."),
            ("requireRoleForCurrentPage", "Exige um ou mais papéis para aceder a uma página."),
        ],
    )
    add_paragraph(
        doc,
        "O aspeto mais importante a reter nesta biblioteca é a centralização da lógica transversal. Quando uma regra é colocada aqui, por exemplo a abertura de sessão ou a exigência de autenticação, ela pode ser reutilizada por múltiplas páginas, reduzindo duplicação e tornando o comportamento mais consistente."
    )

    add_heading(doc, "5. Modelo de dados e relações entre tabelas", 1)
    add_paragraph(
        doc,
        "O modelo de dados encontra-se definido no ficheiro sql/schema.sql. A tabela users representa os utilizadores do sistema, contendo o identificador, o nome de utilizador, o email, a password, o papel, o estado de ativação e o token de ativação. A tabela email-accounts guarda a configuração SMTP usada para enviar o email de ativação e, futuramente, outras notificações."
    )
    add_paragraph(
        doc,
        "A tabela artists armazena artistas distintos, enquanto genres armazena géneros musicais. A tabela songs representa a entidade principal do domínio e referencia um utilizador criador, um artista e um género. Nela são ainda guardados o título, o álbum, o ano, os caminhos da capa e do áudio, a descrição, a visibilidade e a data de criação."
    )
    add_paragraph(
        doc,
        "As categorias são guardadas na tabela categories, distinguindo-se entre categorias primárias e secundárias. A associação entre músicas e categorias é efetuada pela tabela intermédia songs-categories. A meta-informação livre é guardada na tabela songs-meta, permitindo que cada música tenha zero, um ou vários valores associados sem necessidade de alterar a estrutura principal da tabela songs. Por fim, encontram-se já definidas, ainda que não exploradas na totalidade, as tabelas users-subscriptions e reviews, destinadas respetivamente a subscrições por categoria e a avaliações de músicas."
    )
    add_two_col_table(
        doc,
        "Resumo funcional das tabelas principais:",
        [
            ("users", "Utilizadores, credenciais, papel, ativação e token."),
            ("email-accounts", "Conta SMTP usada no envio de emails."),
            ("artists", "Catálogo normalizado de artistas."),
            ("genres", "Catálogo normalizado de géneros."),
            ("songs", "Conteúdo musical principal publicado no sistema."),
            ("categories", "Categorias primárias e secundárias."),
            ("songs-categories", "Relação muitos para muitos entre músicas e categorias."),
            ("songs-meta", "Meta-informação textual associada a músicas."),
            ("users-subscriptions", "Subscrições por categoria para futuras notificações."),
            ("reviews", "Avaliações e comentários por utilizador e por música."),
        ],
    )
    add_paragraph(
        doc,
        "O esquema relacional já revela uma intenção clara de expansão. Ainda que nem todas as tabelas estejam a ser usadas de forma ativa na interface atual, a estrutura foi preparada para suportar mais funcionalidades no futuro, como avaliações, notificações e gestão administrativa mais rica."
    )

    add_heading(doc, "6. Validação dos dados: HTML5 e servidor", 1)
    add_paragraph(
        doc,
        "Uma das decisões mais relevantes do projeto foi a centralização das regras de validação no ficheiro vars.php, o que permite aplicar as mesmas restrições quer no lado do cliente, através de HTML5, quer no lado do servidor, através de preg_match. Esta abordagem segue o modelo ensinado nos exemplos da unidade curricular, em particular na pasta 06-Forms."
    )
    add_paragraph(
        doc,
        "No ficheiro vars.php existem dois níveis de definição. Em primeiro lugar surgem as expressões regulares em formato adequado ao atributo pattern do HTML, como acontece em regex_email, regex_username, regex_password, regex_captcha, regex_song_text, regex_genre e regex_secondary_categories. Em segundo lugar surgem as variantes terminadas em _pattern, nas quais a mesma expressão é encapsulada entre delimitadores, permitindo a sua utilização direta em preg_match no servidor."
    )
    add_code_paragraph(doc, '$regex_email = "^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\\\.[a-zA-Z]{2,}$";')
    add_code_paragraph(doc, '$regex_email_pattern = "/" . $regex_email . "/";')
    add_paragraph(
        doc,
        "Isto significa que, quando um utilizador escreve um email no formulário, o browser pode bloquear imediatamente um valor inválido devido ao atributo pattern, mas, mesmo que esse bloqueio seja contornado, o servidor volta a verificar o mesmo formato antes de aceitar o pedido. A validação do cliente melhora a experiência de utilização; a validação do servidor protege efetivamente a aplicação."
    )
    add_paragraph(
        doc,
        "Para além das expressões regulares, vars.php guarda também atributos de apoio à validação HTML5, como mensagens de ajuda para o atributo title, valores para minlength e maxlength e a constante field_required, aplicada nos campos obrigatórios. Em consequência, os formulários acabam por ficar mais simples e uniformes, uma vez que usam as mesmas variáveis em vez de duplicarem regras diretamente no HTML."
    )

    add_heading(doc, "7. Fluxo de registo de utilizador", 1)
    add_heading(doc, "7.1. Apresentação do formulário", 2)
    add_paragraph(
        doc,
        "O registo começa em formRegisto.php. Essa página inclui Lib/lib.php e vars.php, abre a sessão quando necessário e apresenta um formulário com os campos username, email, password e captcha. Os três primeiros campos usam required, pattern, title, minlength e maxlength, alinhando-se diretamente com as variáveis definidas em vars.php. O campo captcha usa igualmente required, pattern e limites de comprimento, uma vez que o código gerado possui sempre seis caracteres."
    )
    add_paragraph(
        doc,
        "É importante notar que o formulário não executa a lógica de registo propriamente dita. Ele limita-se a recolher dados e a enviá-los para processFormRegisto.php, pelo que a página tem uma responsabilidade estritamente de apresentação."
    )

    add_heading(doc, "7.2. Geração do CAPTCHA", 2)
    add_paragraph(
        doc,
        "O ficheiro captchaImage.php é chamado para gerar a imagem do CAPTCHA. O seu funcionamento é simples: a sessão é iniciada, é criado um código aleatório de seis caracteres, esse código é guardado em $_SESSION['captcha'] e, em seguida, é desenhada uma imagem PNG com o texto e algum ruído visual. A lógica é suficiente para cumprir o objetivo pedagógico de demonstrar uma verificação visual básica."
    )
    add_paragraph(
        doc,
        "A variável de sessão criada nesta fase é depois reutilizada em processFormRegisto.php. Isto demonstra uma ligação direta entre um pedido de geração de imagem e um pedido de submissão de formulário, ambos coordenados pela sessão do utilizador."
    )

    add_heading(doc, "7.3. Processamento do registo", 2)
    add_paragraph(
        doc,
        "O ficheiro processFormRegisto.php recebe o pedido submetido pelo formulário. Em primeiro lugar, é identificado o método HTTP e apenas é aceite POST. Caso o pedido não respeite essa condição, o utilizador é reenviado para a página anterior. De seguida, o CAPTCHA é validado em duas fases: primeiro é verificado o formato, recorrendo a regex_captcha_pattern; depois é comparado o valor submetido com $_SESSION['captcha']. Só após estas duas validações se avança para os restantes dados."
    )
    add_paragraph(
        doc,
        "Depois disso são lidos username, password e email, sendo todos novamente validados no servidor. O username tem de respeitar o padrão definido, a password tem de conter pelo menos uma letra, um número e um comprimento mínimo, e o email tem de cumprir simultaneamente a expressão regular e o filtro FILTER_VALIDATE_EMAIL. Em seguida, são executadas duas verificações de unicidade, recorrendo à função existUserField, a primeira para o nome de utilizador e a segunda para o email."
    )
    add_paragraph(
        doc,
        "Quando todas as validações passam, é gerado um token de ativação e a password é protegida com password_hash. Esse hash é o valor efetivamente guardado em base de dados, deixando de existir armazenamento em texto simples para novos registos. O utilizador é então inserido na tabela users com role igual a utilizador, active igual a zero e o token gerado."
    )

    add_heading(doc, "7.4. Envio do email de ativação", 2)
    add_paragraph(
        doc,
        "Após a criação do utilizador, processFormRegisto.php calcula um link de ativação com base em getAppBaseUrl. Esta função obtém o protocolo, o host e a pasta atual da aplicação, evitando o uso de endereços fixos como localhost ou portas específicas escritas diretamente no código. Posteriormente, o script volta a ligar-se à base de dados para ler a conta SMTP ativa, obtendo o registo mais recente da tabela email-accounts."
    )
    add_paragraph(
        doc,
        "O envio do email é realizado através de PHPMailer. O script configura o servidor SMTP, a porta, a autenticação, o utilizador, a password, o remetente, o reply-to e o destinatário. O corpo da mensagem inclui o link de ativação. Caso o envio falhe, o utilizador recebe uma mensagem de erro; caso tenha sucesso, é redirecionado para o login com uma mensagem a indicar que o email de confirmação foi enviado."
    )

    add_heading(doc, "8. Ativação da conta", 1)
    add_paragraph(
        doc,
        "A ativação da conta é tratada por ativarConta.php. Este ficheiro lê o parâmetro token recebido por GET, valida se o token existe e verifica se existe um utilizador correspondente na base de dados. Quando o token é válido, o registo do utilizador é atualizado, definindo active como um e removendo o token, o que impede a reutilização do mesmo link no futuro."
    )
    add_paragraph(
        doc,
        "A separação entre registo e ativação tem dois efeitos. Em primeiro lugar, demonstra o uso de confirmação por email, frequentemente exigido em aplicações reais. Em segundo lugar, impede que a conta seja usada para login antes de existir validação do endereço eletrónico."
    )

    add_heading(doc, "9. Fluxo de login e sessão", 1)
    add_heading(doc, "9.1. Formulário de autenticação", 2)
    add_paragraph(
        doc,
        "O ficheiro formLogin.php apresenta o formulário de autenticação. Tal como no registo, a página usa vars.php para aplicar required, pattern, title, minlength e maxlength aos campos username e password. Assim, a validação visual imediata segue a mesma lógica centralizada já descrita anteriormente."
    )

    add_heading(doc, "9.2. Processamento das credenciais", 2)
    add_paragraph(
        doc,
        "O ficheiro processFormLogin.php recebe o pedido de autenticação, aceitando POST e, por compatibilidade com os exemplos da unidade curricular, também GET. Os campos são lidos, limpos com trim quando necessário e validados no servidor através de regex_username_pattern e regex_password_pattern. Se houver falha de formato, o utilizador é reenviado para o formulário."
    )
    add_paragraph(
        doc,
        "Se o formato estiver correto, processFormLogin.php chama a função isValid, definida em Lib/lib.php. É esta função que realiza a autenticação propriamente dita. Internamente, isValid liga-se à base de dados, procura um utilizador ativo com o username indicado e obtém o respetivo idUser e password. Depois disso, usa password_verify para comparar a password introduzida com o hash guardado."
    )
    add_paragraph(
        doc,
        "Existe, no entanto, uma camada adicional de compatibilidade: caso a comparação por hash falhe, o código verifica se o valor guardado em base de dados coincide literalmente com a password introduzida. Esta verificação foi mantida para permitir transição suave a partir de registos antigos em texto simples. Quando isso acontece, o login é aceite e a password é imediatamente atualizada para hash. A mesma atualização ocorre quando password_needs_rehash sinaliza necessidade de regenerar o hash segundo o algoritmo atual."
    )

    add_heading(doc, "9.3. Variáveis de sessão", 2)
    add_paragraph(
        doc,
        "Quando a autenticação é válida, processFormLogin.php inicia a sessão, caso esta ainda não exista, e guarda três valores principais: $_SESSION['username'], $_SESSION['id'] e $_SESSION['role']. Estas três variáveis passam a representar a identidade autenticada no resto da aplicação."
    )
    add_two_col_table(
        doc,
        "As variáveis de sessão mais importantes são as seguintes:",
        [
            ("$_SESSION['username']", "Nome de utilizador autenticado, usado sobretudo na interface."),
            ("$_SESSION['id']", "Identificador numérico do utilizador, usado para operações sobre dados próprios."),
            ("$_SESSION['role']", "Papel da conta, usado para controlo de permissões."),
            ("$_SESSION['captcha']", "Último código CAPTCHA gerado para o formulário de registo."),
            ("$_SESSION['locationAfterAuth']", "URL pedida antes do login, utilizada para redirecionamento pós-autenticação."),
        ],
    )
    add_paragraph(
        doc,
        "A presença destas variáveis explica a ligação entre múltiplas páginas. Em termos simples, o projeto não passa informação de utilizador de página para página através de formulários ocultos nem parâmetros na query string; a identidade da sessão fica centralizada no mecanismo de sessão do PHP."
    )

    add_heading(doc, "10. Como são garantidas as permissões e o controlo de acesso", 1)
    add_paragraph(
        doc,
        "O controlo de permissões depende de duas perguntas. A primeira é saber se existe ou não autenticação ativa; a segunda é saber qual o papel do utilizador autenticado. A função isAuthenticated responde à primeira questão verificando a existência de $_SESSION['id']. A função userHasRole responde à segunda, comparando $_SESSION['role'] com uma lista de papéis permitidos."
    )
    add_paragraph(
        doc,
        "A função requireAuthenticationForCurrentPage é usada quando um recurso só pode ser consultado por alguém autenticado. Esta função começa por verificar se a sessão existe; se não existir, guarda a URL atual em $_SESSION['locationAfterAuth'] e reencaminha o utilizador para o login. Mais tarde, após autenticação bem sucedida, processFormLogin.php verifica se locationAfterAuth está preenchida e, caso esteja, envia o utilizador exatamente para a página que tinha tentado abrir. Esta ligação entre proteção de página e redirecionamento pós-login é particularmente importante para compreender o fluxo de conteúdos privados."
    )
    add_paragraph(
        doc,
        "A função requireRoleForCurrentPage acrescenta uma verificação de autorização por papel. É usada nas páginas de upload, gestão de conteúdos e remoção, exigindo que o utilizador tenha o papel simpatizante ou administrador. A função canCurrentUserManageContents usa internamente a mesma lógica e serve sobretudo para decidir se opções como Novo conteúdo ou Meus conteúdos devem ou não ser mostradas na navegação."
    )
    add_paragraph(
        doc,
        "Em termos de comportamento funcional, isto traduz-se no seguinte: o convidado consegue ver apenas músicas públicas no catálogo; o utilizador autenticado comum consegue ver catálogo, iniciar sessão e aceder a conteúdos privados quando tem autorização de sessão; o simpatizante consegue, adicionalmente, publicar e gerir conteúdos; o administrador tem as mesmas permissões de publicação e, no caso da remoção, também pode eliminar conteúdos que não sejam seus."
    )

    add_heading(doc, "11. Catálogo e pesquisa", 1)
    add_paragraph(
        doc,
        "O catálogo principal é implementado em index.php. A página começa por iniciar a sessão, determinar se o utilizador está autenticado e ler o parâmetro q recebido por GET. Este parâmetro representa o texto de pesquisa. Em seguida, é aberta a ligação à base de dados e preparada a consulta principal do catálogo."
    )
    add_paragraph(
        doc,
        "A pesquisa é construída de forma dinâmica. Quando q está vazio, o catálogo mostra todos os conteúdos visíveis de acordo com o estado da sessão. Quando q tem conteúdo, é construído um filtro com LIKE, aplicado aos campos título, artista, género, álbum, descrição, categorias associadas e meta-informação. O termo é escapado com mysqli_real_escape_string antes de ser interpolado na consulta, reduzindo o risco de quebra do SQL. Ainda assim, importa notar que esta parte concreta do projeto poderia, numa fase futura, ser uniformizada para prepared statements, tal como já acontece nos fluxos de autenticação, upload e remoção."
    )
    add_paragraph(
        doc,
        "A visibilidade é tratada através de uma segunda condição. Se não existir sessão autenticada, index.php acrescenta à consulta a cláusula s.visibility = 'public'. Se existir sessão, essa condição não é aplicada, pelo que o catálogo pode mostrar tanto conteúdos públicos como privados. A consulta junta ainda artistas, géneros, categorias agregadas e meta-informação agregada, de forma a que cada cartão seja construído já com os dados necessários."
    )
    add_paragraph(
        doc,
        "Depois da consulta, cada linha do resultado dá origem a um cartão visual com capa, título, artista, género, álbum, ano e estado de visibilidade. O link Ver detalhe envia o identificador da música para songDetails.php, o que faz do catálogo o principal ponto de navegação para o detalhe do conteúdo."
    )

    add_heading(doc, "12. Detalhe da música", 1)
    add_paragraph(
        doc,
        "A página songDetails.php é responsável por mostrar uma música em maior detalhe. O primeiro passo consiste em ler o parâmetro id por GET e validá-lo com FILTER_VALIDATE_INT, rejeitando de imediato valores vazios, não numéricos ou inferiores a um. De seguida, a página consulta a base de dados para obter a música selecionada, o artista, o género e o username do utilizador que a inseriu."
    )
    add_paragraph(
        doc,
        "Se a música não existir, o utilizador é reenviado para o catálogo. Se a música existir, mas tiver visibilidade private e não existir sessão autenticada, a página invoca requireAuthenticationForCurrentPage, o que desencadeia o mecanismo de proteção descrito na secção anterior. Em resultado, o detalhe de uma música privada só se torna visível depois do login."
    )
    add_paragraph(
        doc,
        "Depois da leitura principal da música, songDetails.php executa duas consultas adicionais, uma para obter as categorias associadas e outra para obter os valores de meta-informação. Estas consultas são mantidas separadas da consulta principal para simplificar a construção da página e para permitir que as listas de categorias e meta valores sejam renderizadas de forma autónoma."
    )
    add_paragraph(
        doc,
        "Na interface final são mostrados a capa, o leitor de áudio HTML5, o álbum, o ano, o utilizador que publicou o conteúdo, a data de criação, a descrição, as categorias e a meta-informação. Se a música não tiver capa ou não tiver áudio, a interface também trata esses casos explicitamente."
    )

    add_heading(doc, "13. Upload de novos conteúdos", 1)
    add_heading(doc, "13.1. Formulário de criação", 2)
    add_paragraph(
        doc,
        "O fluxo de upload começa em formUploadSong.php. Esta página exige, logo à partida, que o utilizador tenha papel simpatizante ou administrador. Depois de validar o acesso, liga-se à base de dados e lê todas as categorias existentes, para as apresentar como checkboxes no formulário. São também calculados limites como o ano máximo permitido, que corresponde ao ano atual acrescido de uma unidade."
    )
    add_paragraph(
        doc,
        "O formulário recolhe título, artista, género, álbum, ano, visibilidade, descrição, capa, áudio, categorias existentes, novas categorias secundárias e meta-informação. O áudio é obrigatório; a capa é opcional. Os campos textuais relevantes usam as validações HTML5 definidas em vars.php, enquanto o ano usa min e max, a visibilidade usa required num select e os ficheiros usam accept, restringindo o tipo de ficheiros que o utilizador pode escolher no browser."
    )

    add_heading(doc, "13.2. Processamento do upload", 2)
    add_paragraph(
        doc,
        "O ficheiro processUploadSong.php é o bloco mais extenso do projeto, precisamente porque agrega várias responsabilidades coordenadas. Em primeiro lugar, tal como o formulário, exige o papel simpatizante ou administrador. Em seguida, define um conjunto de funções auxiliares, nomeadamente para dividir listas introduzidas pelo utilizador, garantir a existência das pastas de upload, traduzir códigos de erro de upload, validar e guardar ficheiros, procurar categorias já existentes, criar artistas ou géneros quando necessário, criar categorias secundárias e associar categorias e meta-informação à música."
    )
    add_paragraph(
        doc,
        "A função parseDelimitedValues recebe um texto e divide-o por vírgulas, ponto e vírgula ou mudanças de linha, devolvendo uma lista limpa e sem duplicados. Esta função é usada tanto para categorias secundárias como para meta-informação. A função saveUploadedFile, por sua vez, é central para a componente de ficheiros: valida se o upload é efetivamente um ficheiro submetido via HTTP, determina o MIME type com finfo, confirma se esse MIME type está na lista permitida, gera um nome de ficheiro único e, finalmente, move o ficheiro para a pasta definitiva através de move_uploaded_file."
    )
    add_paragraph(
        doc,
        "Os caminhos de destino são os diretórios uploads/covers e uploads/audio. Estes caminhos são tratados simultaneamente na forma absoluta, necessária para guardar o ficheiro no disco, e relativa, necessária para guardar o caminho reutilizável na base de dados e mais tarde servir a capa ou o áudio pela interface web."
    )
    add_paragraph(
        doc,
        "Depois da validação de todos os campos textuais e do armazenamento dos ficheiros, o script entra na fase transacional com a base de dados. É iniciada uma transação MySQL, garantindo que ou todas as operações relacionadas com a nova música são concluídas, ou nenhuma delas fica persistida. Primeiro é garantida a existência do artista e do género, recorrendo à função getOrCreateNamedEntityId. Depois é inserido o registo principal em songs. De seguida, são associadas as categorias já existentes, são criadas categorias secundárias introduzidas pelo utilizador quando necessário e, por fim, são inseridos os valores de meta-informação."
    )
    add_paragraph(
        doc,
        "Se alguma destas operações falhar, a transação é revertida com rollback e os ficheiros que tinham sido guardados no disco são removidos, evitando inconsistências entre a base de dados e o sistema de ficheiros. Se tudo correr bem, a transação é confirmada com commit e o utilizador é reenviado para myContents.php com o estado uploaded."
    )

    add_two_col_table(
        doc,
        "Funções auxiliares relevantes em processUploadSong.php:",
        [
            ("parseDelimitedValues", "Divide texto delimitado e remove duplicados."),
            ("ensureUploadDirectory", "Cria a pasta de uploads, se ainda não existir."),
            ("getUploadErrorMessage", "Traduz códigos de erro nativos do PHP para mensagens legíveis."),
            ("saveUploadedFile", "Valida MIME type, gera nome único e move o ficheiro."),
            ("getExistingCategoryId", "Verifica se a categoria enviada já existe."),
            ("getOrCreateNamedEntityId", "Procura ou cria artistas e géneros."),
            ("getOrCreateSecondaryCategoryId", "Procura ou cria categorias secundárias."),
            ("attachCategoryToSong", "Liga uma categoria a uma música."),
            ("attachMetaValueToSong", "Insere meta-informação para uma música."),
            ("removeUploadedFiles", "Apaga ficheiros guardados quando ocorre erro posterior."),
        ],
    )

    add_heading(doc, "14. Área Meus conteúdos", 1)
    add_paragraph(
        doc,
        "A página myContents.php apresenta os conteúdos pertencentes ao utilizador autenticado. Tal como no upload, o acesso é condicionado ao papel simpatizante ou administrador. Em primeiro lugar, a página lê o parâmetro status, usado para mostrar mensagens devolvidas após operações de upload ou remoção. Em seguida, consulta a base de dados para obter todas as músicas do utilizador atual, juntando informação de artista, género, categorias e meta-informação."
    )
    add_paragraph(
        doc,
        "A principal utilidade desta página é servir de zona de gestão pessoal. Cada cartão mostra dados resumidos da música, indica se o conteúdo é público ou privado, informa se existe ficheiro áudio associado e disponibiliza duas ações: ver detalhe e apagar. Deste modo, myContents.php funciona como ponte entre a funcionalidade de criação e a funcionalidade de remoção."
    )

    add_heading(doc, "15. Remoção de conteúdos", 1)
    add_paragraph(
        doc,
        "A remoção é processada em processDeleteSong.php. O ficheiro começa por exigir papel compatível com gestão de conteúdos e aceita apenas pedidos POST, o que significa que a remoção não pode ser desencadeada por um simples link GET. Depois disso, o idSong é lido, validado e usado para procurar a música, o seu proprietário e os caminhos de capa e áudio guardados."
    )
    add_paragraph(
        doc,
        "Segue-se a verificação de autorização. Se o utilizador atual não for administrador, só pode remover músicas cujo idUser coincida com o seu id de sessão. Esta regra impede que um simpatizante elimine conteúdos pertencentes a outra conta."
    )
    add_paragraph(
        doc,
        "A fase de remoção também usa transação. Primeiro são apagadas eventuais reviews associadas à música; depois é apagado o registo principal em songs. Após commit, os ficheiros físicos de capa e áudio são removidos do disco. Esta ordem é importante: primeiro garante-se o sucesso da operação na base de dados; só depois se executa a limpeza do sistema de ficheiros."
    )
    add_paragraph(
        doc,
        "O resultado é devolvido a myContents.php através do parâmetro status, permitindo apresentar mensagens como deleted, forbidden ou delete_error. Assim, a experiência de gestão mantém continuidade, mesmo sendo a lógica repartida entre duas páginas diferentes."
    )

    add_heading(doc, "16. Como os fluxos se interligam na prática", 1)
    add_paragraph(
        doc,
        "A melhor forma de perceber a interligação das peças é seguir um caso completo de utilização. Um utilizador visita formRegisto.php, preenche o formulário e introduz o CAPTCHA gerado por captchaImage.php. O pedido é processado por processFormRegisto.php, que valida os dados, cria o registo em users e envia um email com um token. Depois de abrir o link recebido, ativarConta.php altera active para um e elimina o token. Posteriormente, o utilizador autentica-se em formLogin.php e processFormLogin.php, passando a ter as variáveis de sessão preenchidas."
    )
    add_paragraph(
        doc,
        "Se esse utilizador tiver papel simpatizante ou administrador, pode entrar em formUploadSong.php, escolher ficheiros e submeter o formulário. O processamento em processUploadSong.php grava os ficheiros em uploads, cria o registo em songs, associa categorias e meta-informação e, no final, reencaminha a sessão para myContents.php. A partir dessa área, o utilizador pode abrir songDetails.php para consultar um conteúdo individual, ou submeter um POST para processDeleteSong.php, removendo o conteúdo."
    )
    add_paragraph(
        doc,
        "Em paralelo, o catálogo index.php permite observar o efeito global destas operações. Um conteúdo novo, quando público, torna-se visível a convidados e autenticados. Quando privado, continua acessível apenas a quem se encontre autenticado. Se um convidado tentar abrir o detalhe de um conteúdo privado, entra em ação requireAuthenticationForCurrentPage, que memoriza a página e envia o utilizador para o login, concluindo o fluxo com um redirecionamento de regresso após autenticação."
    )

    add_heading(doc, "17. Comentários, refatorização e alinhamento com os exemplos de aula", 1)
    add_paragraph(
        doc,
        "O código foi ajustado para ficar mais próximo do estilo ensinado ao longo do semestre, evitando abstrações desnecessárias e priorizando uma escrita linear, explícita e fácil de seguir. Esse alinhamento é particularmente visível na separação entre formulários e processamentos, no uso de vars.php para centralizar validações HTML5 e na manutenção de um estilo procedural controlado, tal como nos exemplos disponibilizados na pasta de exemplos em PHP."
    )
    add_paragraph(
        doc,
        "Foram ainda adicionados comentários essenciais em pontos de maior complexidade, nomeadamente na autenticação, no controlo de sessão, nas verificações de permissões, no tratamento do CAPTCHA, na construção do catálogo, no detalhe da música e, sobretudo, no fluxo de upload. O objetivo destes comentários não foi repetir o óbvio, mas clarificar a intenção do bloco de código e o motivo da sua existência, seguindo um registo técnico e impessoal coerente com o guia de estilo."
    )
    add_paragraph(
        doc,
        "Do mesmo modo, foram removidos ou reduzidos elementos hardcoded relevantes, como URLs fixos para a aplicação e credenciais reais de SMTP no esquema SQL. O cálculo do endereço base da aplicação passou a ser dinâmico, através de getAppBaseUrl, e o registo de email do schema ficou convertido num placeholder de configuração."
    )

    add_heading(doc, "18. Estado atual do projeto", 1)
    add_paragraph(
        doc,
        "No estado atual, a aplicação já implementa um núcleo funcional bastante significativo. Está disponível o registo com CAPTCHA e ativação por email, o login com passwords protegidas por hash, a gestão de sessão, o controlo de permissões por papel, o catálogo com pesquisa, o detalhe individual das músicas, o upload com capa e áudio, a associação de categorias e meta-informação, a área Meus conteúdos e a remoção de conteúdos."
    )
    add_paragraph(
        doc,
        "Ainda assim, não se encontra concluído todo o escopo potencial do projeto. Continuam por implementar, ou por consolidar, funcionalidades como a edição de conteúdos, as reviews e classificações, o painel de administração, a gestão de subscrições e notificações e eventuais integrações externas. Para além disso, algumas consultas de leitura, em particular no catálogo e no detalhe, poderiam ser refatorizadas futuramente para prepared statements, de forma a uniformizar o estilo de acesso à base de dados em todos os pontos da aplicação."
    )

    add_heading(doc, "19. Estratégia prática para compreender o projeto a fundo", 1)
    add_paragraph(
        doc,
        "Para dominar efetivamente o projeto, recomenda-se uma abordagem iterativa. Numa primeira leitura, deve ser seguida a ordem proposta na secção três, com o objetivo de identificar o papel de cada ficheiro. Numa segunda leitura, deve ser escolhido um fluxo completo, por exemplo o registo ou o upload, e acompanhado passo a passo com o navegador e com a base de dados, observando o valor das variáveis relevantes, o SQL executado e os efeitos produzidos nas tabelas e nos ficheiros."
    )
    add_paragraph(
        doc,
        "Uma técnica particularmente útil consiste em selecionar uma página, como processUploadSong.php, e responder sempre às mesmas perguntas: que dados entram, onde são validados, que funções auxiliares são chamadas, que tabelas são afetadas, que caminhos de ficheiros são produzidos e para onde o utilizador é redirecionado no final. Ao repetir este exercício para cada fluxo, a aplicação deixa de parecer um conjunto disperso de ficheiros e passa a ser percebida como um sistema com etapas claramente encadeadas."
    )
    add_paragraph(
        doc,
        "Também é recomendável abrir em simultâneo o formulário e o respetivo processamento. Por exemplo, ao estudar o registo, deve-se manter formRegisto.php ao lado de processFormRegisto.php; ao estudar o login, formLogin.php ao lado de processFormLogin.php; ao estudar o upload, formUploadSong.php ao lado de processUploadSong.php. Esta leitura em pares torna evidente a relação entre os nomes dos campos HTML e os pontos do código que os recebem e tratam no servidor."
    )

    add_heading(doc, "20. Conclusão", 1)
    add_paragraph(
        doc,
        "A compreensão profunda deste projeto depende menos da quantidade de código e mais da capacidade de o organizar mentalmente por fluxos e responsabilidades. Uma vez identificado que Lib/db.php trata da ligação, Lib/lib.php trata da lógica transversal, vars.php centraliza as regras de validação, os formulários apresentam dados e os processamentos executam a lógica, a estrutura global torna-se bastante mais legível. A partir daí, cada funcionalidade pode ser entendida como uma sequência relativamente previsível de passos: receber dados, validar, consultar ou alterar a base de dados, ajustar a sessão quando necessário e produzir uma página ou um redirecionamento."
    )
    add_paragraph(
        doc,
        "Em suma, o projeto já possui uma base funcional sólida e pedagogicamente coerente com o que foi trabalhado ao longo do semestre. O presente guia foi concebido precisamente para transformar essa base num material de estudo, permitindo passar de uma leitura fragmentada do código para uma compreensão integrada da arquitetura e do comportamento da aplicação."
    )

    doc.save(OUTPUT_DOCX)


if __name__ == "__main__":
    build_document()
