<div align="right">
  🇧🇷 <a href="./README.md">Português</a> | 🇬🇧 <a href="./docs/readme/README.en.md">English</a> 
</div>

# GLPI New Entity Plugin - Criação de toda a estrutura de uma nova entidade em uma única tela
[![GLPI 11](https://img.shields.io/badge/GLPI-11-blue.svg)](https://glpi-project.org/)
[![GLPI 12](https://img.shields.io/badge/GLPI-12-FFD700.svg)](https://glpi-project.org/)
[![License: GPL v3+](https://img.shields.io/badge/License-GPL%20v3%2B-green.svg)](https://www.gnu.org/licenses/gpl-3.0.html)

<p align="center">
  <img src="./docs/images/logo.svg" alt="GLPI New Entity Logo" width="150"><br><br>
</p>

O **GLPI New Entity Plugin** é um plugin de "onboarding" rápido e otimizado desenvolvido para o GLPI 11/12. Ele tem o propósito de automatizar a configuração estrutural completa de um novo Setor / Departamento em um único formulário unificado ("Wizard"). 

Ao invés de navegar por diversas telas diferentes do GLPI para criar entidades, configurar perfis, vincular usuários, criar grupos, associar técnicos e montar catálogos de serviços (categorias), este plugin resolve todo o processo em uma única tela, garantindo extrema agilidade, organização padronizada e minimizando erros humanos.

## ✨ Funcionalidades Principais

*   **Criação Rápida de Entidade:** Cria imediatamente uma nova entidade sob uma entidade-pai escolhida.
*   **Clonagem de Perfis Nativos:** Permite selecionar perfis preexistentes suportados (como Admin ou Atendimento) e cloná-los, nomeando-os automaticamente com o prefixo da sigla do novo setor (Ex: `[DC] - Admin`). Perfis com privilégios globais (Super-Admin) são intencionalmente bloqueados por segurança.
*   **Vinculação Direta por E-mail:** Basta colar uma lista de e-mails, separados por vírgula ou quebra de linha. O plugin busca o usuário no banco de dados e automaticamente vincula o perfil à nova entidade em escopo recursivo.
    *   Opcionalmente, ative **Este deve ser o Perfil Padrão destes usuários** em um ou mais perfis. Para cada usuário, o perfil Admin marcado tem prioridade; caso contrário, prevalece o vínculo mais recente entre os perfis marcados. A entidade também é definida como padrão. Sem seleção, as preferências existentes são mantidas para os vínculos preservados.
*   **Gerenciamento Inteligente de Grupos e Subgrupos:**
    *   Cria automaticamente um "Grupo Pai" nomeado com a sigla do setor `(SIGLA)`.
    *   Permite a criação de múltiplos Subgrupos aninhados de forma dinâmica.
    *   Associa os técnicos atendentes aos respectivos subgrupos (ou diretamente ao Grupo Pai) a partir de uma lista de e-mails.
*   **Construção Automática de Árvore de Categorias ITIL:**
    *   Aceita listas hierárquicas em formato de texto usando hífens (ex: `- Hardware`, `-- Manutenção`, `--- Reparos`).
    *   Cria categorias de incidentes e requisições perfeitamente aninhadas com apenas um clique.
*   **Abas de Configuração desde a Inclusão:** As abas aparecem já no formulário de criação, oferecendo uma visão das configurações disponíveis. Para acessá-las e salvar suas configurações, primeiro crie a estrutura da entidade na aba principal.
*   **Configurações Dinâmicas:** Após criar a estrutura, personalize fluxos e modelos do setor nas abas:
    *   **Modelos de Chamado**
    *   **Respostas Básicas**
    *   **Soluções Básicas**
    *   **Motivos de Pendências**
    *   **Modelos de Notificação:** Aba imediatamente anterior a Notificações, com cópia dos modelos nativos, tipo, todos os idiomas do GLPI, assunto e editor HTML com visualização do código-fonte. As demais traduções e o CSS da origem são preservados. O campo Notificação é somente leitura e mostra as associações salvas na aba Notificações, em Padrão (Modelo de Notificação). Os modelos são globais no GLPI: editar um modelo já salvo afeta todas as notificações que o utilizam; copiar cria outro modelo sem alterar a origem.
    *   **Notificações**
    *   **Formulários Padrões**
*   **Controle de Acesso e Segurança Nativos:** Desenvolvido seguindo os padrões mais rígidos de desenvolvimento seguro do GLPI. A interface e todos os fluxos de criação (endpoints) são protegidos pela matriz dinâmica de direitos do sistema (ACL). A instalação concede acesso de forma inteligente a todos os perfis com nível de Super-Admin de forma nativa e agnóstica, não dependendo de IDs engessados e não gerando poluição visual para os demais usuários.
*   **Edição e Atualização Sincronizada:** Em caso de ajustes futuros, o sistema armazena os metadados e permite reeditar os grupos, vínculos de e-mails ou nomes do setor a partir de um registro central.
*   **Proteção do Preenchimento:** Preserva um rascunho do assistente após erros e avisa antes de sair de formulários com alterações não salvas.
*   **Seletores e Cópia de Modelos:** Os seletores de categorias ITIL, modelos de acompanhamento e de solução são agrupados por entidade; ao carregar uma cópia, um indicador informa que a operação está em andamento.

## 🛠️ Requisitos

*   **GLPI:** Versão 11.0.0 ou superior.
*   **PHP:** Versões suportadas pelo GLPI 11 ou superior (8.1, 8.2, 8.3, 8.4).

## 🚀 Instalação

1. Baixe os arquivos do repositório ou clone este projeto no diretório de plugins do seu servidor GLPI:
   ```bash
   cd /var/www/html/glpi/plugins/
   git clone https://github.com/andrefelipeufcg/glpinewentity.git
   ```
2. Certifique-se de que a pasta se chama estritamente `glpinewentity`. Corrija a nomenclatura se o git baixar com um sufixo diferente.
3. Acesse a interface web do GLPI com seu usuário **Super-Admin**.
4. Navegue até **Configurar > Plug-ins**.
5. Na lista, localize o `GLPI New Entity`, clique no botão de **Instalar** (ícone de pasta) e depois no botão **Ativar** (ícone de ligar).

## 🖥️ Como Usar

1. Entre no GLPI utilizando um usuário com perfil **Super-Admin**.
2. No menu principal superior, navegue até **Configurar > GLPI New Entity**.
![Menu do Plugin](./docs/images/screenshot1.png)
3. Você visualizará uma lista (vazia caso seja a primeira vez) das estruturas de setores gerenciadas pelo plugin.
![Lista de Setores Vazia](./docs/images/screenshot2.png)
4. Clique em **Adicionar** (ou botão "+" dependendo do seu tema).
![Botão de Adicionar](./docs/images/screenshot3.png)
5. Siga as instruções do Wizard. As abas de configuração também são exibidas na inclusão, mas só podem ser acessadas depois que a entidade for salva:
![Preenchimento do Wizard](./docs/images/screenshot4.png)
   *   **Entidade-Pai e Sigla:** Indique a localização na árvore corporativa e a sigla (que dará nome à entidade e aos grupos).
   *   **Perfis:** Ao criar um perfil, determine de onde cloná-lo e quais os e-mails dos encarregados daquele setor para herdarem esse acesso de forma recursiva. Na edição, o seletor de origem aparece somente para perfis novos.
       Os perfis padrão (Admin e Atendimento) e adicionais possuem o botão **Remover**, com o mesmo ícone de lixeira dos grupos. A remoção altera apenas a tela até salvar. Na criação, perfis removidos não são criados; na edição, salvar e confirmar exclui definitivamente o perfil existente do GLPI e seus vínculos de usuários em todas as entidades, mesmo que existam usuários associados. É obrigatório manter pelo menos um perfil.
   *   **Subgrupos e Técnicos:** Adicione quantos subgrupos precisar, e cole todos os e-mails dos técnicos responsáveis.
   *   **Catálogo (Categorias):** Cole ou escreva sua árvore de categorias usando "-" para subníveis.
6. Clique em **Salvar**.

Se ocorrer um erro ao criar ou atualizar a estrutura, os dados preenchidos no Wizard ficam preservados na sessão para corrigir e tentar novamente, incluindo perfis, usuários, grupos e categorias. Na inclusão, os dados são recuperados apenas no retorno após o erro; ao abrir uma nova inclusão, o formulário começa vazio. Se a entidade já tiver sido criada parcialmente, o formulário continua na edição dessa entidade. Na edição, o rascunho é removido após salvar com sucesso.

![Lista de Setores](./docs/images/screenshot5.png)

7. **Ajustes e Configurações Avançadas:** As abas já aparecem durante a inserção. Após criar a estrutura, acesse-as no formulário ou retorne à lista e clique no nome do setor para editá-lo. Elas permitem personalizar a operação da entidade:

![Abas de Configuração](./docs/images/screenshot6.png)

   *   **Estrutura da entidade:** Retorna ao formulário do Wizard para edição de membros, grupos e categorias.
   *   **Modelos de Chamado:** Crie e associe templates de chamados específicos.
   *   **Respostas Básicas:** Configure textos padronizados para os atendimentos.
   *   **Soluções Básicas:** Padronize soluções frequentes para o fechamento. O tipo de solução selecionado é criado na entidade do setor, mesmo quando pertence a outra entidade; um tipo de mesmo nome já existente na entidade é reutilizado.
   *   **Motivos de Pendências:** Defina motivos customizados para pausar os chamados.
   *   **Modelos de Notificação:** Copie ou edite modelos e traduções usados pelas notificações. Esses modelos são globais no GLPI.
   *   **Notificações:** Ajuste ou sobrescreva os alertas de e-mail do setor.
  *   **Formulários:** Gerencie formulários vinculados ao setor. Em **Copiar de...**, apenas formulários não excluídos são exibidos, incluindo os inativos. O campo **Ativo** carrega o estado do formulário selecionado e define o estado do novo clone.

Em cada aba de configuração, clique em **Salvar** para salvar e aplicar as alterações à entidade.

## Integração com plugin de transferência de chamados

Quando a integração estiver habilitada e o plugin de transferência configurado estiver ativo e for compatível, o assistente exibe opções para permitir transferências para a entidade, utilizar cada perfil nas transferências e adicionar os membros de cada subgrupo ao grupo atribuído padrão. As opções ficam ativadas por padrão para novos itens; na edição, refletem as configurações salvas.

A integração vem desativada por padrão. Na página de configuração do GLPI New Entity em **Configurar > Plugins**, habilite a integração e informe o nome exato da pasta do plugin de transferência em `plugins` ou `marketplace` (por exemplo, `transferticketentity`). O nome deve ter até 50 caracteres e conter apenas letras ou números, respeitando maiúsculas e minúsculas da pasta. O plugin deve estar instalado, ativado e oferecer as classes e convenções de namespace e de tabela esperadas; a integração não é automaticamente compatível com qualquer plugin de transferência. A listagem e a criação de entidades continuam disponíveis em **Configurar > GLPI New Entity**.

A configuração rejeita pastas inexistentes ou sem `setup.php`. Se o plugin informado estiver inativo ou não oferecer a interface esperada, a tela apresenta um aviso e a integração permanece inativa. Se a integração for desativada, nenhuma alteração é feita no plugin de transferência. É possível trocar o plugin configurado; a sincronização usa o grupo de atribuição e os grupos marcados no plugin atual, sem modificar o grupo de atribuição anterior.

Ao salvar, as opções de entidade e perfil aplicam os valores configurados nas abas Entidades e Perfis do plugin de transferência, preservando as demais seleções. A sincronização exige um Grupo atribuído padrão válido e o mantém igual à união dos membros de todos os grupos marcados. Inclusões e remoções nesses grupos também acionam a sincronização. Membros adicionados manualmente ao grupo de atribuição são removidos se não pertencerem a nenhum grupo marcado.

As seleções também são preservadas no rascunho do assistente após erros. Com o plugin de transferência desativado, os controles não aparecem e suas configurações não são alteradas.

## ⚙️ Estrutura Técnica e Classes

*   `setup.php`: Inicialização, ganchos (hooks) e registro no núcleo do GLPI.
*   `front/config.form.php`: Configurações gerais do plugin.
*   `front/sector.php`: Interface principal (Listagem).
*   `front/sector.form.php`: View principal (Formulário do Wizard e abas de configuração).
*   `src/Menu.php`: Lógica exclusiva para inserção e restrição (Super-Admin) no menu superior nativo de "Configurar" do GLPI.
*   `src/Sector.php`: Classe CRUD básica e motor central de renderização de abas dinâmicas, estendendo `CommonDBTM`.
*   `src/Wizard.php`: Coração da criação inicial. Contém a lógica estrutural, manipulação do banco, criação de cópias de perfis e validação de e-mails.
*   `src/TransferBridge.php`: Integração opcional de entidades, perfis e grupos com o plugin de transferência configurado.
*   `src/Builders/`: Classes especializadas (`TicketTemplateBuilder`, `NotificationBuilder`, `FormBuilder`, etc.) responsáveis por aplicar individualmente cada padronização gerada nas abas.

## 📜 Licença

GPLv3+ - Distribuído sob as mesmas diretrizes da licença open-source do ecossistema GLPI.
