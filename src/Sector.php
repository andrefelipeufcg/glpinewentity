<?php
/**
 * -----------------------------------------------------------------------
 * GLPI New Entity — src/Sector.php
 * Model principal para armazenamento dos setores criados.
 * -----------------------------------------------------------------------
 */

namespace GlpiPlugin\Glpinewentity;

use CommonDBTM;
use Plugin;
use Session;
use Entity;
use Html;
use Profile;
use Glpi\UI\IllustrationManager;

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

// GLPI 12 exige tipagem forte em $rightname (string), enquanto GLPI 10/11 proíbe.
if ((new \ReflectionProperty('\CommonDBTM', 'rightname'))->hasType()) {
    abstract class SectorBase extends CommonDBTM {
        public static string $rightname = 'plugin_glpinewentity';
    }
} else {
    abstract class SectorBase extends CommonDBTM {
        public static $rightname = 'plugin_glpinewentity';
    }
}

class Sector extends SectorBase {
    
    public function __construct() {
        $this->get_item_to_display_tab = true;
        parent::__construct();
    }

    private static function trimSectorFields(array $input): array|false {
        foreach (['sector_name', 'sector_abbr'] as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = trim($input[$field]);
                if ($input[$field] === '') {
                    Session::addMessageAfterRedirect(__('O nome do setor e a sigla são obrigatórios.', 'glpinewentity'), false, ERROR);
                    return false;
                }
            }
        }
        return $input;
    }

    public function prepareInputForAdd($input) {
        return self::trimSectorFields(parent::prepareInputForAdd($input));
    }

    public function prepareInputForUpdate($input) {
        return self::trimSectorFields(parent::prepareInputForUpdate($input));
    }

    /**
     * Valida se o perfil ativo do usuário atual é um perfil de Super-Admin
     * nativo do GLPI (id 4 ou perfis criados a partir dele marcados internamente).
     */
    private static function isStrictSuperAdmin(): bool {
        if (!isset($_SESSION['glpiactiveprofile']['id'])) {
            return false;
        }
        $superAdminIds = \Profile::getSuperAdminProfilesId();
        return in_array($_SESSION['glpiactiveprofile']['id'], (array)$superAdminIds);
    }

    public static function canCreate(): bool {
        return self::isStrictSuperAdmin() && Session::haveRight('plugin_glpinewentity', CREATE);
    }

    public static function canView(): bool {
        return self::isStrictSuperAdmin() && Session::haveRight('plugin_glpinewentity', READ);
    }

    public static function canUpdate(): bool {
        return self::isStrictSuperAdmin() && Session::haveRight('plugin_glpinewentity', UPDATE);
    }

    public static function canDelete(): bool {
        return self::isStrictSuperAdmin() && Session::haveRight('plugin_glpinewentity', PURGE);
    }

    public function canCreateItem(): bool {
        return self::canCreate();
    }

    public function canViewItem(): bool {
        return self::canView();
    }

    public function canUpdateItem(): bool {
        return self::canUpdate();
    }

    public function canDeleteItem(): bool {
        return self::canDelete();
    }

    /**
     * Nome que aparece na interface do GLPI
     */

    public static function getIcon() {
        return 'ti ti-building-community';
    }

    /**
     * Usa as páginas públicas do plugin para evitar URLs inferidas diferentes no servidor.
     */
    public static function getSearchURL($full = true): string {
        global $CFG_GLPI;
        $path = \Plugin::getPhpDir('glpinewentity', false) . '/front/sector.php';
        return $full ? $CFG_GLPI['root_doc'] . $path : $path;
    }

    public static function getFormURL($full = true): string {
        global $CFG_GLPI;
        $path = \Plugin::getPhpDir('glpinewentity', false) . '/front/sector.form.php';
        return $full ? $CFG_GLPI['root_doc'] . $path : $path;
    }

    public static function getTypeName($nb = 0) {
        return _n('Estrutura da entidade', 'Estruturas da entidade', $nb, 'glpinewentity');
    }

    /**
     * Define o campo usado como 'nome' para que o GLPI crie os links corretamente.
     */
    public static function getNameField() {
        return 'sector_abbr';
    }

    /**
     * Define as colunas que aparecem na tela de busca (Grid)
     */
    public function rawSearchOptions() {
        $tab = [];

        $tab[] = [
            'id'                 => 'common',
            'name'               => __('Characteristics')
        ];

        // 1. Sigla
        $tab[] = [
            'id'                 => '1',
            'table'              => $this->getTable(),
            'field'              => 'sector_abbr',
            'name'               => __('Sigla', 'glpinewentity'),
            'datatype'           => 'itemlink',
        ];

        // 2. Nome do Setor
        $tab[] = [
            'id'                 => '2',
            'table'              => $this->getTable(),
            'field'              => 'sector_name',
            'name'               => __('Nome do Setor', 'glpinewentity'),
            'datatype'           => 'string',
        ];

        // 3. Entidade Pai (Ligação com glpi_entities através do campo entities_id da nossa tabela)
        $tab[] = [
            'id'                 => '3',
            'table'              => 'glpi_entities',
            'field'              => 'completename',
            'name'               => __('Entidade Pai', 'glpinewentity'),
            'datatype'           => 'itemlink',
        ];

        return $tab;
    }

    public function defineTabs($options = []) {
        $ong = [];
        $this->addDefaultFormTab($ong); // Aba principal
        foreach ($this->getTabNameForItem($this) as $number => $title) {
            $ong[__CLASS__ . '$' . $number] = $title;
        }
        return $ong;
    }

    public function showTabsContent($options = []) {
        if ((int)($options['id'] ?? $this->getID()) > 0) {
            parent::showTabsContent($options);
            return;
        }

        // O GLPI limita itens novos à aba principal em defineAllTabs().
        $tabs = $this->defineTabs($options);
        $mainTitle = array_shift($tabs);
        $tabs[-1] = self::createTabEntry(__('All'), 0, null, 'ti ti-layout-list');
        $warning = json_encode(
            __('Crie a estrutura da entidade primeiro, antes de acessar as outras abas de configuração.', 'glpinewentity'),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        echo "<div class='d-flex card-tabs flex-column flex-md-row vertical'>";
        echo "<ul class='nav nav-tabs flex-row flex-md-column d-none d-md-block' id='tabspanel' style='min-width: 200px' role='tablist'>";
        echo "<li class='nav-item ms-0'><a href='#' class='nav-link justify-content-between pe-1 active' id='glpinewentity-new-main-tab' role='tab' aria-selected='true'>{$mainTitle}</a></li>";
        foreach ($tabs as $title) {
            echo "<li class='nav-item ms-0'><a href='#' class='nav-link justify-content-between pe-1' role='tab' aria-selected='false' data-requires-entity>{$title}</a></li>";
        }
        echo "</ul>";
        echo "<select class='form-select border-2 rounded-0 rounded-top d-md-none mb-2' id='glpinewentity-new-tabs-select' aria-label='" . htmlspecialchars(__('Selecionar uma aba', 'glpinewentity'), ENT_QUOTES) . "'>";
        echo "<option value='main'>" . htmlspecialchars(strip_tags($mainTitle), ENT_QUOTES) . "</option>";
        foreach ($tabs as $key => $title) {
            echo "<option value='" . htmlspecialchars((string)$key, ENT_QUOTES) . "'>" . htmlspecialchars(strip_tags($title), ENT_QUOTES) . "</option>";
        }
        echo "</select>";
        echo "<div class='tab-content p-2 flex-grow-1 card border-start-0' style='min-height: 150px'>";
        echo "<div class='tab-pane active show' role='tabpanel'>";
        $this->showForm(0, $options);
        echo "</div></div></div>";

        echo Html::scriptBlock("
            document.getElementById('glpinewentity-new-main-tab').addEventListener('click', function (event) {
                event.preventDefault();
            });
            document.querySelectorAll('#tabspanel [data-requires-entity]').forEach(function (tab) {
                tab.addEventListener('click', function (event) {
                    event.preventDefault();
                    alert({$warning});
                });
            });
            document.getElementById('glpinewentity-new-tabs-select').addEventListener('change', function () {
                if (this.value !== 'main') {
                    this.value = 'main';
                    alert({$warning});
                }
            });
        ");
    }

    public function getTabNameForItem(\CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() == __CLASS__) {
            $ong = [];
            $ong[1] = self::createTabEntry(__('Modelos de Chamado', 'glpinewentity'), 0, $item::class, 'ti ti-ticket');
            $ong[2] = self::createTabEntry(__('Respostas Básicas', 'glpinewentity'), 0, $item::class, 'ti ti-messages');
            $ong[3] = self::createTabEntry(__('Soluções Básicas', 'glpinewentity'), 0, $item::class, 'ti ti-bulb');
            $ong[4] = self::createTabEntry(__('Motivos de Pendências', 'glpinewentity'), 0, $item::class, 'ti ti-clock-pause');
            $ong[7] = self::createTabEntry(__('Modelos de Notificação', 'glpinewentity'), 0, $item::class, 'ti ti-mail');
            $ong[5] = self::createTabEntry(__('Notificações', 'glpinewentity'), 0, $item::class, 'ti ti-bell');
            $ong[6] = self::createTabEntry(__('Formulários', 'glpinewentity'), 0, $item::class, 'ti ti-clipboard-list');
            return $ong;
        }
        return '';
    }

    private static function renderTransferSwitch(string $name, string $label, bool $checked, string $class = ''): string {
        require_once __DIR__ . '/TransferBridge.php';
        if (!TransferBridge::active()) return '';
        return "<label class='form-check form-switch' style='margin-top: 10px;'><input type='checkbox' class='form-check-input "
            . htmlspecialchars($class, ENT_QUOTES) . "' name='" . htmlspecialchars($name, ENT_QUOTES) . "' value='1'"
            . ($checked ? ' checked' : '') . "><span class='form-check-label'>" . htmlspecialchars(__($label, 'glpinewentity'), ENT_QUOTES) . "</span></label>";
    }

    private static function renderTransferProfile(string $key, int $id = 0): string {
        require_once __DIR__ . '/TransferBridge.php';
        if (!TransferBridge::active()) return '';
        return str_replace("value='1'", "value='" . htmlspecialchars($key, ENT_QUOTES) . "'", self::renderTransferSwitch('transfer_profiles[]', 'Permitir transferência de chamados utilizando este perfil', $id <= 0 || TransferBridge::profileEnabled($id), 'profile-transfer-switch'));
    }

    private static function renderDefaultProfileSwitch(string $value, bool $checked = false, bool $template = false): string {
        $name = $template ? '' : " name='default_profile[]'";
        $checkedAttr = $checked ? ' checked' : '';
        return "<label class='form-check form-switch' style='margin-top: 10px;'>"
            . "<input class='form-check-input profile-default-switch' type='checkbox'{$name} value='"
            . htmlspecialchars($value, ENT_QUOTES) . "'{$checkedAttr}>"
            . "<span class='form-check-label'>"
            . htmlspecialchars(__('Este deve ser o Perfil Padrão destes usuários', 'glpinewentity'), ENT_QUOTES)
            . "</span></label>";
    }

    public static function displayTabContentForItem(\CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() != __CLASS__) {
            return false;
        }
        if ((int)$item->getID() <= 0) {
            echo "<div class='alert alert-warning'>" . htmlspecialchars(
                __('Crie a estrutura da entidade primeiro, antes de acessar as outras abas de configuração.', 'glpinewentity'),
                ENT_QUOTES
            ) . "</div>";
            return false;
        }

        $titles = [
            1 => 'Modelos de Chamado',
            2 => 'Respostas Básicas',
            3 => 'Soluções Básicas',
            4 => 'Motivos de Pendências',
            7 => 'Modelos de Notificação',
            5 => 'Notificações',
            6 => 'Formulários',
        ];
        $title = $titles[$tabnum] ?? '';

        global $DB, $CFG_GLPI;

        // Recupera metadata
        $meta = json_decode($item->fields['metadata'] ?? '{}', true) ?: [];
        $tabKey = 'tab_' . $tabnum;
        $savedConfigs = $meta['configs'][$tabKey] ?? [];

        if ($tabnum == 6 && $DB->tableExists('glpi_forms_forms')) {
            // A ilustração exibida é sempre a do formulário nativo, não a do metadata do plugin.
            foreach ($savedConfigs as $idx => $config) {
                $generatedId = (int)($config['generated_id'] ?? 0);
                if ($generatedId <= 0) {
                    continue;
                }
                $nativeForm = $DB->request([
                    'SELECT' => ['illustration'],
                    'FROM'   => 'glpi_forms_forms',
                    'WHERE'  => ['id' => $generatedId],
                    'LIMIT'  => 1,
                ])->current();
                $nativeIllustration = $nativeForm !== null
                    ? trim((string)($nativeForm['illustration'] ?? ''))
                    : '';
                if ($nativeIllustration !== '') {
                    $savedConfigs[$idx]['illustration'] = $nativeIllustration;
                } elseif (trim((string)($config['illustration'] ?? '')) === '') {
                    $savedConfigs[$idx]['illustration'] = 'request-service';
                }
            }

            $savedFormIds = [];
            foreach ($savedConfigs as $config) {
                $generatedId = (int)($config['generated_id'] ?? 0);
                if ($generatedId > 0) {
                    $savedFormIds[$generatedId] = true;
                }
            }

            $entityId = (int)($meta['entity_id'] ?? 0);
            if ($entityId > 0) {
                $iterator = $DB->request([
                    'SELECT' => ['id', 'name', 'description', 'forms_categories_id', 'illustration', 'is_active'],
                    'FROM'   => 'glpi_forms_forms',
                    'WHERE'  => ['entities_id' => $entityId],
                    'ORDER'  => 'name ASC',
                ]);
                foreach ($iterator as $form) {
                    $formId = (int)$form['id'];
                    if (!isset($savedFormIds[$formId])) {
                        $savedConfigs[] = [
                            'generated_id'       => $formId,
                            'name'               => $form['name'],
                            'description'        => $form['description'] ?? '',
                            'forms_categories_id' => (int)($form['forms_categories_id'] ?? 0),
                            'illustration'       => self::sanitizeIllustration($form['illustration'] ?? ''),
                            'is_active'          => (int)($form['is_active'] ?? 1),
                        ];
                    }
                }
            }
        }

        if ($tabnum == 7) {
            foreach ($savedConfigs as &$config) {
                $generatedId = (int)($config['generated_id'] ?? 0);
                if ($generatedId > 0) {
                    $config = array_replace($config, Builders\NotificationTemplateBuilder::read($generatedId));
                }
                $notificationNames = [];
                if ($generatedId > 0) {
                    foreach ($DB->request([
                        'SELECT' => ['glpi_notifications.name'],
                        'FROM' => 'glpi_notifications',
                        'INNER JOIN' => ['glpi_notifications_notificationtemplates' => [
                            'ON' => ['glpi_notifications_notificationtemplates' => 'notifications_id', 'glpi_notifications' => 'id'],
                        ]],
                        'WHERE' => ['glpi_notifications_notificationtemplates.notificationtemplates_id' => $generatedId,
                                    'glpi_notifications.entities_id' => (int)($meta['entity_id'] ?? 0)],
                        'ORDER' => 'glpi_notifications.name ASC',
                    ]) as $notification) {
                        $notificationNames[] = $notification['name'];
                    }
                }
                $config['notification_names'] = implode(', ', array_unique($notificationNames));
            }
            unset($config);
        }

        // Definições por aba
        $tableMapping = [
            1 => 'glpi_tickettemplates',
            2 => 'glpi_itilfollowuptemplates',
            3 => 'glpi_solutiontemplates',
            4 => 'glpi_pendingreasons',
            7 => 'glpi_notificationtemplates',
            5 => 'glpi_notifications', // Para notificações, copiamos de outras notifications
            6 => 'glpi_plugin_formcreator_forms', // Se tiver Formcreator (mas no Builder usamos nativo glpi_forms, entao testamos)
        ];

        // Verifica glpi_forms vs glpi_plugin_formcreator_forms
        if ($tabnum == 6) {
            if ($DB->tableExists('glpi_forms_forms')) {
                $tableMapping[6] = 'glpi_forms_forms';
            }
        }

        // Busca modelos existentes no GLPI para o select "Copiar de..."
        $existingModels = [];
        $tableName = $tableMapping[$tabnum] ?? '';
        if ($tableName && $DB->tableExists($tableName)) {
            $entityNames = [];
            foreach ($DB->request(['SELECT' => ['id', 'name', 'completename'], 'FROM' => 'glpi_entities']) as $entRow) {
                $entityNames[(int)$entRow['id']] = $entRow['completename'] !== '' && $entRow['completename'] !== null
                    ? $entRow['completename']
                    : $entRow['name'];
            }

            $modelQuery = [
                'SELECT' => $tabnum == 7 ? ['id', 'name'] : ['id', 'name', 'entities_id'],
                'FROM'   => $tableName,
                'ORDER'  => 'name ASC'
            ];
            if ($tabnum == 6) {
                $modelQuery['WHERE'] = ['is_deleted' => 0];
            }
            $iterator = $DB->request($modelQuery);
            // Agrupado por entidade; modelos "[Padrão]" vêm primeiro dentro de cada grupo.
            $groupsPadrao = [];
            $groupsNormal = [];
            foreach ($iterator as $row) {
                if ($tabnum == 7) {
                    $existingModels[$row['id']] = $row['name'];
                    continue;
                }
                $entityId = (int)($row['entities_id'] ?? 0);
                $modelLabel = $tabnum == 6 ? $row['name'] . ' - ID ' . (int)$row['id'] : $row['name'];
                if (preg_match('/^\[padr(?:a|ã)o\]/iu', $row['name'])) {
                    $groupsPadrao[$entityId][$row['id']] = $modelLabel;
                } else {
                    $groupsNormal[$entityId][$row['id']] = $modelLabel;
                }
            }
            $entityIdsWithModels = array_unique(array_merge(array_keys($groupsPadrao), array_keys($groupsNormal)));
            usort($entityIdsWithModels, function ($a, $b) use ($entityNames) {
                return strcasecmp($entityNames[$a] ?? '', $entityNames[$b] ?? '');
            });
            foreach ($entityIdsWithModels as $entityId) {
                $label = $entityNames[$entityId] ?? ('#' . $entityId);
                $existingModels[$label] = ($groupsPadrao[$entityId] ?? []) + ($groupsNormal[$entityId] ?? []);
            }
        }

        // Determina os campos que serão exibidos baseado na aba
        $hasContentField = in_array($tabnum, [1, 2, 3]); // Modelos, Respostas, Soluções

        $extraOptions = [];
        if ($tabnum == 7) {
            $extraOptions['itemtypes'] = [];
            foreach ($CFG_GLPI['notificationtemplates_types'] ?? [] as $notificationType) {
                if (class_exists($notificationType)) {
                    $extraOptions['itemtypes'][$notificationType] = $notificationType::getTypeName(1);
                }
            }
            asort($extraOptions['itemtypes']);
        }
        if ($tabnum == 1 && $DB->tableExists('glpi_itilcategories')) {
            $categoryEntityNames = [];
            foreach ($DB->request(['SELECT' => ['id', 'name', 'completename'], 'FROM' => 'glpi_entities']) as $entityRow) {
                $categoryEntityNames[(int)$entityRow['id']] = $entityRow['completename'] ?: $entityRow['name'];
            }
            $categoriesByEntity = [];
            $catIter = $DB->request([
                'SELECT' => ['id', 'completename', 'entities_id'],
                'FROM' => 'glpi_itilcategories',
                'ORDER' => 'completename ASC'
            ]);
            foreach ($catIter as $row) {
                $categoriesByEntity[(int)$row['entities_id']][$row['id']] = $row['completename'];
            }
            $categoryEntityIds = array_keys($categoriesByEntity);
            usort($categoryEntityIds, static function ($a, $b) use ($categoryEntityNames) {
                return strcasecmp($categoryEntityNames[$a] ?? ('#' . $a), $categoryEntityNames[$b] ?? ('#' . $b));
            });
            foreach ($categoryEntityIds as $entityId) {
                $extraOptions['categories'][] = [
                    'label' => $categoryEntityNames[$entityId] ?? ('#' . $entityId),
                    'items' => $categoriesByEntity[$entityId],
                ];
            }
        }
        if ($tabnum == 3) {
            $extraOptions['solutiontypes'] = [];
            if ($DB->tableExists('glpi_solutiontypes')) {
                foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_solutiontypes', 'ORDER' => 'name ASC']) as $row) {
                    $extraOptions['solutiontypes'][$row['id']] = $row['name'];
                }
            }
        }
        if ($tabnum == 4) {
            $extraOptions['calendars'] = [];
            if ($DB->tableExists('glpi_calendars')) {
                foreach ($DB->request(['FROM' => 'glpi_calendars']) as $row) {
                    $extraOptions['calendars'][$row['id']] = $row['name'];
                }
            }
            $templateEntityNames = [];
            foreach ($DB->request(['SELECT' => ['id', 'name', 'completename'], 'FROM' => 'glpi_entities']) as $entityRow) {
                $templateEntityNames[(int)$entityRow['id']] = $entityRow['completename'] ?: $entityRow['name'];
            }
            foreach (['itilfollowuptemplates' => 'glpi_itilfollowuptemplates', 'solutiontemplates' => 'glpi_solutiontemplates'] as $key => $table) {
                $extraOptions[$key] = [];
                $templatesByEntity = [];
                if ($DB->tableExists($table)) {
                    foreach ($DB->request(['SELECT' => ['id', 'name', 'entities_id'], 'FROM' => $table, 'ORDER' => 'name ASC']) as $row) {
                        $templatesByEntity[(int)$row['entities_id']][$row['id']] = $row['name'];
                    }
                }
                $entityIds = array_keys($templatesByEntity);
                usort($entityIds, static function ($a, $b) use ($templateEntityNames) {
                    return strcasecmp($templateEntityNames[$a] ?? ('#' . $a), $templateEntityNames[$b] ?? ('#' . $b));
                });
                foreach ($entityIds as $entityId) {
                    $extraOptions[$key][] = [
                        'label' => $templateEntityNames[$entityId] ?? ('#' . $entityId),
                        'items' => $templatesByEntity[$entityId],
                    ];
                }
            }
            $extraOptions['frequencies'] = [];
            if (class_exists('PendingReason')) {
                $extraOptions['frequencies'] = \PendingReason::getFollowupFrequencyValues();
                $extraOptions['res_limits'] = \PendingReason::getFollowupsBeforeResolutionValues();
            }
        }
        if ($tabnum == 5) {
            $extraOptions['templates'] = [];
            if ($DB->tableExists('glpi_notificationtemplates')) {
                foreach ($DB->request(['FROM' => 'glpi_notificationtemplates']) as $row) {
                    $extraOptions['templates'][$row['id']] = $row['name'];
                }
            }
            $extraOptions['itemtypes'] = [];
            global $CFG_GLPI;
            if (isset($CFG_GLPI['notificationtemplates_types']) && is_array($CFG_GLPI['notificationtemplates_types'])) {
                foreach ($CFG_GLPI['notificationtemplates_types'] as $type) {
                    if ($itemObj = \getItemForItemtype($type)) {
                        $extraOptions['itemtypes'][$type] = $itemObj->getTypeName();
                    } else {
                        $extraOptions['itemtypes'][$type] = $type;
                    }
                }
            } else {
                $extraOptions['itemtypes'] = ['Ticket' => 'Ticket'];
            }
            $extraOptions['events'] = [];
            if (class_exists('NotificationTarget')) {
                $target = \NotificationTarget::getInstanceByType('Ticket');
                if ($target) {
                    $extraOptions['events'] = $target->getAllEvents();
                    $extraOptions['all_targets'] = [];
                    $extraOptions['all_exclusions'] = [];
                    $allowed_exclusion_types = [\Notification::PROFILE_TYPE, \Notification::GROUP_TYPE];

                    // Instanciar o NotificationTarget para CADA evento possível,
                    // pois targets são condicionais ao evento e os plugins (ex: Behaviors)
                    // adicionam targets via hook ITEM_ADD_TARGETS no construtor.
                    $targetClass = get_class($target);
                    foreach (array_keys($extraOptions['events']) as $evt) {
                        try {
                            $evtTarget = new $targetClass(null, $evt);
                            if (isset($evtTarget->notification_targets) && isset($evtTarget->notification_targets_labels)) {
                                foreach ($evtTarget->notification_targets as $key => $val) {
                                    if (isset($extraOptions['all_targets'][$key])) {
                                        continue; // já adicionado por outro evento
                                    }
                                    $parts = explode('_', $key);
                                    if (count($parts) >= 2) {
                                        $type = $parts[0];
                                        $id = $parts[1];
                                        if (isset($evtTarget->notification_targets_labels[$type][$id])) {
                                            $label = $evtTarget->notification_targets_labels[$type][$id];
                                            $extraOptions['all_targets'][$key] = $label;
                                            if (in_array((int)$type, $allowed_exclusion_types, true)) {
                                                $extraOptions['all_exclusions'][$key] = $label;
                                            }
                                        }
                                    }
                                }
                            }
                        } catch (\Throwable $e) {
                            // ignorar erros de instanciação por evento
                        }
                    }
                    asort($extraOptions['all_targets']);
                    asort($extraOptions['all_exclusions']);
                }
            }
        }

        if ($tabnum == 6 && $DB->tableExists('glpi_forms_categories')) {
            $catIter = $DB->request([
                'SELECT' => ['id', 'name', 'completename'],
                'FROM'   => 'glpi_forms_categories',
                'ORDER'  => 'completename ASC'
            ]);
            foreach ($catIter as $row) {
                $extraOptions['form_categories'][$row['id']] = !empty($row['completename']) ? $row['completename'] : $row['name'];
            }
        }

        $ajax_save_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/save_draft_configs.php';
        $ajax_generate_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/generate_configs.php';

        echo "<div class='center' style='margin-top: 20px;'>";
        echo "<form id='form_configs_tab_{$tabnum}' data-track-changes='true' data-glpinewentity-track='true'>";
        echo "<input type='hidden' name='action' value='save_draft'>";
        echo "<input type='hidden' name='sector_id' value='{$item->getID()}'>";
        echo "<input type='hidden' name='tabnum' value='{$tabnum}'>";
        if ($tabnum == 6) {
            echo "<div id='removed-configs-tab-{$tabnum}'></div>";
        }

        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2' style='font-size: 1.2em;'>Configuração de {$title}</th></tr>";

        echo "<tr class='tab_bg_1'><td colspan='2' style='padding: 20px;'>";
        echo "<div style='margin-bottom: 20px; text-align: left; padding: 10px;  border-radius: 5px;'>";
        echo "Crie ou edite os itens abaixo. Você pode selecionar um modelo existente do GLPI em <strong>'Copiar de...'</strong> para que a padronização use as mesmas configurações (campos, descrições, etc). Se não selecionar, será criado um item básico com o Nome (e Conteúdo, se aplicável) informados.";
        echo "</div>";

        echo "<style>
            .config-block .select2-container, 
            .config-block .select2-selection--single {
                max-width: none !important;
            }
            .glpinewentity-copy-overlay {
                align-items: center; background: rgba(0, 0, 0, .65); color: #fff;
                display: flex; flex-direction: column; font-size: 1.1rem; gap: 12px;
                inset: 0; justify-content: center; position: fixed; z-index: 2000;
            }
            .glpinewentity-copy-spinner {
                animation: glpinewentity-copy-spin .8s linear infinite;
                border: 5px solid rgba(255, 255, 255, .3); border-radius: 50%;
                border-top-color: #fff; height: 42px; width: 42px;
            }
            @keyframes glpinewentity-copy-spin { to { transform: rotate(360deg); } }
        </style>";

        echo "<div id='items-container-tab-{$tabnum}'>";

        // Template oculto para adicionar novos
        echo self::renderConfigBlockTemplate($tabnum, $hasContentField, $existingModels, $extraOptions);

        // Renderiza as configurações existentes.
        foreach ($savedConfigs as $idx => $config) {
            echo self::renderConfigBlock($tabnum, $hasContentField, $existingModels, $config, $idx, $extraOptions);
        }
        echo "</div>";

        echo "<div style='text-align: left; padding: 10px 0;'>";
        echo "<button type='button' class='btn btn-success btn-sm' style='color: white !important;' onclick='addConfigItem({$tabnum})'><i class='fas fa-plus' style='margin-right: 5px;'></i> Adicionar Item</button>";
        echo "</div>";

        echo "</td></tr>";

        // Botões de Ação
        echo "<tr class='tab_bg_2'><td class='center' colspan='2' style='padding: 20px;'>";

        echo "<button type='button' id='btn_generate_{$tabnum}' class='btn btn-primary' onclick='generateSectorConfigs({$item->getID()}, {$tabnum})'>";
        echo "<i class='fas fa-save' style='margin-right: 5px;'></i> Salvar";
        echo "</button>";

        echo "</td></tr>";

        echo "</table>";
        echo "</form>";
        echo "</div>";

        // JavaScript
        $ajax_get_template_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/get_template_data.php';
        $ajax_render_richtext_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/render_richtext.php';
        $ajax_render_form_category_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/render_form_category.php';
        $ajax_render_illustration_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/render_illustration.php';
        $ajax_render_solution_type_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/render_solution_type.php';
        $default_illustration_preview = json_encode((new IllustrationManager())->renderIcon('request-service', 100));
        $needsLegacyIllustrationPicker = (int) GLPI_VERSION < 12;

        echo "<script>
        var useLegacyIllustrationPicker = " . json_encode($needsLegacyIllustrationPicker) . ";

        function decodeBase64Utf8(value) {
            let binary = atob(value);
            let bytes = Uint8Array.from(binary, function(character) {
                return character.charCodeAt(0);
            });
            return new TextDecoder('utf-8').decode(bytes);
        }

        function handleBrokenIllustration(image) {
            if (!(image instanceof HTMLImageElement) || !image.src.includes('/CustomIllustration/')) {
                return;
            }
            // Só reverte para o padrão se a imagem realmente falhou ao carregar.
            if (!image.complete || image.naturalWidth > 0) {
                return;
            }

            const container = image.closest('[data-glpi-illustration-picker]');
            const customPreview = image.closest('[data-glpi-icon-picker-value-preview-custom]');
            if (customPreview && container) {
                const input = container.querySelector('[data-glpi-icon-picker-value]');
                const nativePreview = container.querySelector('[data-glpi-icon-picker-value-preview-native]');
                if (input) {
                    input.value = 'request-service';
                }
                customPreview.classList.add('d-none');
                if (nativePreview) {
                    nativePreview.classList.remove('d-none');
                    nativePreview.innerHTML = {$default_illustration_preview};
                }
                return;
            }

            const option = image.closest('[data-glpi-icon-picker-value]');
            if (option) {
                option.remove();
            }
        }

        document.addEventListener('error', function(event) {
            handleBrokenIllustration(event.target);
        }, true);

        async function initializeIllustrationPickers(scope = document) {
            if (!useLegacyIllustrationPicker) {
                return;
            }

            try {
                const module = await import('{$CFG_GLPI['root_doc']}/js/modules/IllustrationPicker/Controller.js');
                scope.querySelectorAll('.illustration-wrapper [data-glpi-icon-picker-value]').forEach(function(input) {
                    const pickerContainer = input.parentElement;
                    if (!pickerContainer || pickerContainer.dataset.glpinewentityIllustrationPicker === 'initialized') {
                        return;
                    }

                    const modalSelector = pickerContainer.querySelector('[data-bs-target]')?.getAttribute('data-bs-target');
                    const modal = modalSelector ? pickerContainer.querySelector(modalSelector) : null;
                    if (!modal) {
                        return;
                    }

                    pickerContainer.dataset.glpinewentityIllustrationPicker = 'initialized';
                    pickerContainer.querySelectorAll('img').forEach(handleBrokenIllustration);
                    new module.GlpiIllustrationPickerController(pickerContainer, modal, 'custom:');
                });
            } catch (error) {
                console.error('Unable to initialize the illustration picker.', error);
            }
        }

        function addConfigItem(tabnum) {
            let container = $('#items-container-tab-' + tabnum);
            let template = container.find('.config-block.template').clone();
            template.removeClass('template');
            template.show();
            
            // Reseta inputs
            template.find('input[type=\"text\"], textarea').val('');
            template.find('select').val('0');

            // Limpa Select2 para recriar
            template.find('.select2-container').remove();
            let selects = template.find('select');
            selects.removeClass('select2-hidden-accessible').removeAttr('data-select2-id').removeAttr('tabindex').removeAttr('aria-hidden').show();
            selects.find('option').removeAttr('data-select2-id');

            container.append(template);
            const pendingControls = [];
            template.data('pending-controls', pendingControls);
            template.find('[data-bs-toggle=tooltip]').each(function() {
                bootstrap.Tooltip.getOrCreateInstance(this);
            });
            glpinewentityUnsaved.mark(document.getElementById('form_configs_tab_' + tabnum));
            
            // Inicializa Select2
            template.find('.select2-copy-from, .select2-cat, .select2-calendar, .select2-freq, .select2-foltpl, .select2-fbr, .select2-soltpl, .select2-soltype, .select2-itemtype, .select2-event, .select2-tpl, .select2-target, .select2-exclusion').select2({ width: '100%' });

            // Substituir textarea simples por Rich Text (abas 1, 2, 3)
            if ([1, 2, 3].indexOf(tabnum) !== -1) {
                let plainTextarea = template.find('textarea.input-content');
                if (plainTextarea.length > 0) {
                    let wrapper = $('<div class=\"input-content-wrapper\"></div>');
                    plainTextarea.replaceWith(wrapper);
                    
                    pendingControls.push($.ajax({
                        url: '{$ajax_render_richtext_url}',
                        type: 'POST',
                        data: { name: 'items_content[]', value: '' },
                        success: function(html) {
                            wrapper.html(html);
                        }
                    }));
                }
            }
            
            if (tabnum == 7) {
                template.find('.input-translations').val('{}');
                template.find('.input-language').val('').trigger('change');
                template.find('.input-itemtype').val('Ticket').trigger('change');
                template.find('.select2-language').select2({ width: '100%' });
                const plainHtml = template.find('textarea.input-content-html');
                const htmlWrapper = $('<div class=\"input-html-wrapper\"></div>');
                plainHtml.replaceWith(htmlWrapper);
                pendingControls.push($.ajax({
                    url: '{$ajax_render_richtext_url}', type: 'POST',
                    data: { name: 'items_content_html[]', value: '' },
                    success: function(html) { htmlWrapper.html(html); }
                }));
            }

            // Buscar categoria de form via AJAX para tab 6 (mantém macro/botões nativos do GLPI)
            if (tabnum == 3) {
                let solutionTypeWrapper = template.find('.solutiontype-wrapper');
                if (solutionTypeWrapper.length > 0) {
                    pendingControls.push($.ajax({
                        url: '{$ajax_render_solution_type_url}',
                        type: 'POST',
                        data: { type_id: 0 },
                        success: function(html) {
                            solutionTypeWrapper.html(html);
                        }
                    }));
                }
            }

            if (tabnum == 6) {
                // O clone herdaria os IDs do modal do template; renderiza um seletor novo.
                let illustrationWrapper = template.find('.illustration-wrapper');
                if (illustrationWrapper.length > 0) {
                    illustrationWrapper.empty();
                    pendingControls.push($.ajax({
                        url: '{$ajax_render_illustration_url}',
                        type: 'POST',
                        data: { illustration: 'request-service' },
                        success: function(html) {
                            illustrationWrapper.html(html);
                            initializeIllustrationPickers(illustrationWrapper.get(0));
                        }
                    }));
                }

                let categoryWrapper = template.find('.form-category-wrapper');
                if (categoryWrapper.length > 0) {
                    pendingControls.push($.ajax({
                        url: '{$ajax_render_form_category_url}',
                        type: 'POST',
                        data: { category_id: 0 },
                        success: function(html) {
                            categoryWrapper.html(html);
                        }
                    }));
                }
                
                // Inicializa Rich Text para a descrição
                let plainDesc = template.find('textarea.input-description');
                if (plainDesc.length > 0) {
                    let descWrapper = $('<div class=\"input-description-wrapper\"></div>');
                    plainDesc.replaceWith(descWrapper);
                    
                    pendingControls.push($.ajax({
                        url: '{$ajax_render_richtext_url}',
                        type: 'POST',
                        data: { name: 'items_description[]', value: '' },
                        success: function(html) {
                            descWrapper.html(html);
                        }
                    }));
                }
            }
        }

        $(document).on('click', '.btn-remove-config', function() {
            let block = $(this).closest('.config-block');
            glpinewentityUnsaved.mark(block.closest('form').get(0));
            let generatedId = parseInt(block.find('.input-generated-id').val(), 10) || 0;
            let tabnum = $('#form_configs_tab_6').length ? 6 : 0;
            if (tabnum === 6 && generatedId > 0) {
                $('#removed-configs-tab-6').append(
                    $('<input>', { type: 'hidden', name: 'removed_items_generated_id[]', value: generatedId })
                );
            }
            let editorId = block.find('.input-content-wrapper textarea').attr('id');
            if (editorId && typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
                tinymce.get(editorId).remove();
            }
            block.remove();
        });

        $(document).on('change', '.select2-copy-from', function() {
            let id = $(this).val();
            let tabnum = $(this).data('tab');
            let block = $(this).closest('.config-block');
            const selectionVersion = (block.data('copy-selection-version') || 0) + 1;
            block.data('copy-selection-version', selectionVersion);
            const previousRequest = block.data('copy-request');
            if (previousRequest) previousRequest.abort();

            if (id > 0) {
                const overlay = $('<div class=\"glpinewentity-copy-overlay\" role=\"status\" aria-live=\"polite\"><div class=\"glpinewentity-copy-spinner\"></div><div>Carregando...</div></div>');
                $('body').append(overlay);
                const hideOverlay = function() { overlay.remove(); };
                const request = $.ajax({
                    url: '{$ajax_get_template_url}',
                    type: 'POST',
                    data: { id: id, tabnum: tabnum },
                    success: function(response) {
                        $.when.apply($, block.data('pending-controls') || []).done(function() {
                        hideOverlay();
                        if (block.data('copy-selection-version') !== selectionVersion || !block.closest('body').length) return;
                        if (response.success && response.data) {
                            block.find('.input-name').val(response.data.name || '');
                            
                            // Busca o editor TinyMCE no wrapper (blocos renderizados pelo servidor) ou pelo textarea simples (blocos clonados)
                            let contentTextarea = block.find('.input-content-wrapper textarea').first();
                            if (contentTextarea.length === 0) {
                                contentTextarea = block.find('textarea.input-content');
                            }
                            let contentEditorId = contentTextarea.attr('id');
                            if (contentEditorId && typeof tinymce !== 'undefined' && tinymce.get(contentEditorId)) {
                                tinymce.get(contentEditorId).setContent(response.data.content || '');
                            } else {
                                contentTextarea.val(response.data.content || '');
                            }
                            
                            if (response.data.type) {
                                block.find('.input-type').val(response.data.type).trigger('change');
                            } else {
                                block.find('.input-type').val('1').trigger('change');
                            }
                            
                            if (response.data.itilcategories_id !== undefined) {
                                block.find('.input-category').val(response.data.itilcategories_id).trigger('change');
                            } else {
                                block.find('.input-category').val('0').trigger('change');
                            }

                            if (tabnum == 3) {
                                let soltypeSelect = block.find('select[name=\"items_solutiontypes_id[]\"]');
                                if (soltypeSelect.length > 0) {
                                    let typeId = response.data.solutiontypes_id || '0';
                                    let typeName = response.data.solutiontypes_name || '';
                                    if (typeId != '0' && typeName !== '') {
                                        if (soltypeSelect.find('option[value=\"' + typeId + '\"]').length === 0) {
                                            soltypeSelect.append(new Option(typeName, typeId, true, true));
                                        }
                                    }
                                    soltypeSelect.val(typeId).trigger('change');
                                } else {
                                    block.find('.input-solutiontypes-id').val(response.data.solutiontypes_id || '0').trigger('change');
                                }
                                block.find('.input-comment').val(response.data.comment || '');
                            }

                            if (tabnum == 4) {
                                block.find('.input-is-default').val(response.data.is_default || '0');
                                block.find('.input-is-pending-per-default').val(response.data.is_pending_per_default || '0');
                                block.find('.input-calendars-id').val(response.data.calendars_id || '0').trigger('change');
                                block.find('.input-followup-frequency').val(response.data.followup_frequency || '0').trigger('change');
                                block.find('.input-itilfollowuptemplates-id').val(response.data.itilfollowuptemplates_id || '0').trigger('change');
                                block.find('.input-followups-before-resolution').val(response.data.followups_before_resolution || '0').trigger('change');
                                block.find('.input-solutiontemplates-id').val(response.data.solutiontemplates_id || '0').trigger('change');
                                block.find('.input-comment').val(response.data.comment || '');
                            }

                            if (tabnum == 7) {
                                block.find('.input-itemtype').val(response.data.itemtype || 'Ticket').trigger('change');
                                block.removeData('translation-language');
                                block.find('.input-translations').val(JSON.stringify(Object.assign({}, response.data.translations || {})));
                                block.find('.input-language').val(response.data.language || '').trigger('change');
                                block.find('.input-subject').val(response.data.subject || '');
                                block.find('.input-content-text').val(response.data.content_text || '');
                                const textarea = block.find('.input-html-wrapper textarea');
                                const editor = typeof tinymce !== 'undefined' && textarea.attr('id') ? tinymce.get(textarea.attr('id')) : null;
                                if (editor) { editor.setContent(response.data.content_html || ''); }
                                else { textarea.val(response.data.content_html || ''); }
                            }

                            if (tabnum == 5) {
                                block.find('.input-is-active').val(response.data.is_active !== undefined ? response.data.is_active : '1');
                                block.find('.input-itemtype').val(response.data.itemtype || 'Ticket').trigger('change');
                                block.find('.input-event').val(response.data.event || 'new').trigger('change');
                                block.find('.input-attach-documents').val(response.data.attach_documents !== undefined ? response.data.attach_documents : '-2');
                                block.find('.input-allow-response').val(response.data.allow_response !== undefined ? response.data.allow_response : '1');
                                block.find('.input-notificationtemplates-id').val(response.data.notificationtemplates_id || '0').trigger('change');
                                block.find('.input-comment').val(response.data.comment || '');
                                
                                if (response.data.target) {
                                    block.find('.input-target').val(response.data.target).trigger('change');
                                } else {
                                    block.find('.input-target').val('').trigger('change');
                                }
                                
                                if (response.data.exclusion) {
                                    block.find('.input-exclusion').val(response.data.exclusion).trigger('change');
                                } else {
                                    block.find('.input-exclusion').val('').trigger('change');
                                }
                            }

                            if (tabnum == 6) {
                                block.find('.input-is-active').val(response.data.is_active !== undefined ? response.data.is_active : '1');
                                let textarea = block.find('.input-description-wrapper textarea');
                                let editorId = textarea.attr('id');
                                if (editorId && typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
                                    tinymce.get(editorId).setContent(response.data.description || '');
                                } else {
                                    textarea.val(response.data.description || '');
                                }
                                let formsCatSelect = block.find('select[name=\"items_forms_categories_id[]\"]');
                                if (formsCatSelect.length > 0) {
                                    // O dropdown nativo busca a opção remota antes de selecioná-la.
                                    formsCatSelect.trigger('setValue', response.data.forms_categories_id || '0');
                                }
                                
                                let container = block.find('.illustration-wrapper');
                                if (container.length > 0) {
                                    // Não transfere uploads personalizados entre formulários.
                                    // No GLPI 12, o valor pode apontar para um arquivo temporário/excluído,
                                    // que o controlador do seletor mantém no estado inicial.
                                    let illustrationVal = response.data.illustration || 'request-service';
                                    if (illustrationVal.indexOf('custom:') === 0) {
                                        illustrationVal = 'request-service';
                                    }

                                    let hiddenInput = container.find('[data-glpi-icon-picker-value]');
                                    hiddenInput.val(illustrationVal);

                                    let nativePreview = container.find('[data-glpi-icon-picker-value-preview-native]');
                                    let customPreview = container.find('[data-glpi-icon-picker-value-preview-custom]');
                                    let placeholderPreview = container.find('[data-glpi-icon-picker-value-preview-placeholder]');
                                    nativePreview.html(response.data.illustration_preview || {$default_illustration_preview});
                                    nativePreview.removeClass('d-none');
                                    customPreview.addClass('d-none');
                                    placeholderPreview.addClass('d-none');
                                }
                            }
                        } else {
                            alert(response.error || 'Não foi possível carregar o modelo selecionado.');
                        }
                        }).fail(function() {
                            hideOverlay();
                            if (block.data('copy-selection-version') === selectionVersion) {
                                alert('Não foi possível preparar os campos do modelo. Recarregue a página e tente novamente.');
                            }
                        });
                    },
                    error: function(xhr, status) {
                        hideOverlay();
                        if (status !== 'abort' && block.data('copy-selection-version') === selectionVersion) {
                            alert('Não foi possível carregar o modelo selecionado. Tente novamente.');
                        }
                    }
                });
                block.data('copy-request', request);
            } else {
                if (tabnum == 7) {
                    block.removeData('translation-language');
                    block.find('.input-translations').val('{}');
                    block.find('.input-language').val('').trigger('change');
                    block.find('.input-itemtype').val('Ticket').trigger('change');
                }
                block.find('.input-name').val('');
                
                // Limpar editor das abas 1, 2 e 3 se existir
                let contentTextarea = block.find('.input-content-wrapper textarea').first();
                if (contentTextarea.length === 0) {
                    contentTextarea = block.find('textarea.input-content');
                }
                let contentEditorId = contentTextarea.attr('id');
                if (contentEditorId && typeof tinymce !== 'undefined' && tinymce.get(contentEditorId)) {
                    tinymce.get(contentEditorId).setContent('');
                } else {
                    contentTextarea.val('');
                }

                block.find('.input-type').val('1');
                block.find('.input-category').val('0').trigger('change');
                
                if (tabnum == 3) {
                    let soltypeSelect = block.find('select[name=\"items_solutiontypes_id[]\"]');
                    if (soltypeSelect.length > 0) {
                        soltypeSelect.val('0').trigger('change');
                    } else {
                        block.find('.input-solutiontypes-id').val('0').trigger('change');
                    }
                    block.find('.input-comment').val('');
                }

                if (tabnum == 4) {
                    block.find('.input-is-default').val('0');
                    block.find('.input-is-pending-per-default').val('0');
                    block.find('.input-calendars-id').val('0').trigger('change');
                    block.find('.input-followup-frequency').val('0').trigger('change');
                    block.find('.input-itilfollowuptemplates-id').val('0').trigger('change');
                    block.find('.input-followups-before-resolution').val('0').trigger('change');
                    block.find('.input-solutiontemplates-id').val('0').trigger('change');
                    block.find('.input-comment').val('');
                }
                
                if (tabnum == 5) {
                    block.find('.input-is-active').val('1');
                    block.find('.input-itemtype').val('Ticket').trigger('change');
                    block.find('.input-event').val('new').trigger('change');
                    block.find('.input-attach-documents').val('-2');
                    block.find('.input-allow-response').val('1');
                    block.find('.input-notificationtemplates-id').val('0').trigger('change');
                    block.find('.input-comment').val('');
                    block.find('.input-target').val('').trigger('change');
                    block.find('.input-exclusion').val('').trigger('change');
                }

                if (tabnum == 6) {
                    block.find('.input-is-active').val('1');
                    let textarea = block.find('.input-description-wrapper textarea');
                    let editorId = textarea.attr('id');
                    if (editorId && typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
                        tinymce.get(editorId).setContent('');
                    } else {
                        textarea.val('');
                    }
                    let formsCatSelect = block.find('select[name=\"items_forms_categories_id[]\"]');
                    if (formsCatSelect.length > 0) {
                        formsCatSelect.trigger('setValue', '0');
                    }
                    
                    let container = block.find('.illustration-wrapper');
                    if (container.length > 0) {
                        let hiddenInput = container.find('[data-glpi-icon-picker-value]');
                        hiddenInput.val('request-service');
                        let nativePreview = container.find('[data-glpi-icon-picker-value-preview-native]');
                        nativePreview.html({$default_illustration_preview});
                        nativePreview.removeClass('d-none');
                        container.find('[data-glpi-icon-picker-value-preview-custom]').addClass('d-none');
                    }
                }
            }
        });

        function generateSectorConfigs(sectorId, tabnum) {
            let confirmMsg = 'Atenção: Isso irá criar os registros definitivos no GLPI vinculados a esta entidade.\\nDeseja prosseguir?';
            if (tabnum === 7) {
                confirmMsg = 'Os modelos de notificação são globais no GLPI. Alterações em um modelo já salvo afetam todas as notificações que o utilizam. Deseja prosseguir?';
            }
            if (tabnum === 6) {
                confirmMsg = 'Atenção! O salvamento irá criar, atualizar e remover formulários conforme as seguintes configurações:\\nFormulários não gerenciados pelo plugin (externos) que forem removidos desta tela serão INATIVADOS. Formulários gerenciados pelo plugin que forem removidos desta tela serão INATIVADOS se tiverem respostas e EXCLUÍDOS definitivamente se não tiverem respostas.\\nDeseja prosseguir com a sincronização?';
            }
            if(confirm(confirmMsg)) {
                const form = document.getElementById('form_configs_tab_' + tabnum);
                if (!glpinewentityUnsaved.confirmOtherChanges(form)) return;
                
                let btn = $('#btn_generate_' + tabnum);
                let originalHtml = btn.html();
                btn.prop('disabled', true);
                btn.html('<i class=\"fas fa-spinner fa-spin\" style=\"margin-right: 5px;\"></i> Salvando...');

                // Salva as configurações antes de aplicá-las à entidade.
                if (typeof tinymce !== 'undefined') {
                    tinymce.triggerSave();
                }
                if (tabnum == 7) {
                    $('#form_configs_tab_7 .config-block:not(.template)').each(function() {
                        storeNotificationTranslation($(this));
                    });
                }
                let formData = $('#form_configs_tab_' + tabnum).serialize();
                const savedRevision = glpinewentityUnsaved.snapshot();
                $.ajax({
                    url: '{$ajax_save_url}',
                    type: 'POST',
                    data: formData,
                    success: function(saveResp) {
                        if(saveResp.success) {
                            $.ajax({
                                url: '{$ajax_generate_url}',
                                type: 'POST',
                                data: {
                                    action: 'generate',
                                    sector_id: sectorId,
                                    tabnum: tabnum
                                },
                                success: function(genResp) {
                                    if(genResp.success) {
                                        glpinewentityUnsaved.clearThrough(savedRevision);
                                        window.location.reload();
                                    } else {
                                        btn.prop('disabled', false).html(originalHtml);
                                        alert('As configurações foram salvas, mas não puderam ser aplicadas: ' + (genResp.error || 'Erro desconhecido'));
                                    }
                                },
                                error: function() {
                                    btn.prop('disabled', false).html(originalHtml);
                                    alert('As configurações foram salvas, mas houve um erro na requisição para aplicá-las.');
                                }
                            });
                        } else {
                            btn.prop('disabled', false).html(originalHtml);
                            alert('Erro ao salvar configurações: ' + (saveResp.error || 'Erro desconhecido'));
                        }
                    },
                    error: function() {
                        btn.prop('disabled', false).html(originalHtml);
                        alert('Erro na requisição de salvamento.');
                    }
                });
            }
        }

        function storeNotificationTranslation(block) {
            const language = block.data('translation-language');
            if (language === undefined) { return; }
            const translations = JSON.parse(block.find('.input-translations').val() || '{}');
            const textarea = block.find('.input-html-wrapper textarea');
            const editor = typeof tinymce !== 'undefined' && textarea.attr('id') ? tinymce.get(textarea.attr('id')) : null;
            translations[language] = {
                subject: block.find('.input-subject').val() || '',
                content_html: editor ? editor.getContent() : (textarea.val() || ''),
                content_text: block.find('.input-content-text').val() || ''
            };
            block.find('.input-translations').val(JSON.stringify(translations));
        }
        $(document).off('change.glpinewentityLanguage', '.input-language').on('change.glpinewentityLanguage', '.input-language', function() {
            const block = $(this).closest('.config-block');
            storeNotificationTranslation(block);
            const language = $(this).val() || '';
            const translations = JSON.parse(block.find('.input-translations').val() || '{}');
            const translation = translations[language] || {};
            block.find('.input-subject').val(translation.subject || '');
            block.find('.input-content-text').val(translation.content_text || '');
            const textarea = block.find('.input-html-wrapper textarea');
            const editor = typeof tinymce !== 'undefined' && textarea.attr('id') ? tinymce.get(textarea.attr('id')) : null;
            if (editor) { editor.setContent(translation.content_html || ''); }
            else { textarea.val(translation.content_html || ''); }
            block.data('translation-language', language);
        });

        // Inicializa Rich Text (TinyMCE) via AJAX para os blocos marcados como pendentes
        // (evita o problema de DOMEval do jQuery ao carregar conteúdo de aba via AJAX)
        $(function() {
            document.querySelectorAll('[data-glpi-illustration-picker] img').forEach(handleBrokenIllustration);
            $('.richtext-pending').each(function() {
                let wrapper = $(this);
                let fieldName = wrapper.data('field-name');
                let encodedValue = wrapper.data('field-value') || '';
                let decodedValue = '';
                try { decodedValue = decodeBase64Utf8(encodedValue); } catch(e) { decodedValue = ''; }

                const block = wrapper.closest('.config-block');
                const pendingControls = block.data('pending-controls') || [];
                block.data('pending-controls', pendingControls);
                pendingControls.push($.ajax({
                    url: '{$ajax_render_richtext_url}',
                    type: 'POST',
                    data: { name: fieldName, value: decodedValue },
                    success: function(html) {
                        wrapper.html(html);
                        wrapper.removeClass('richtext-pending');
                    }
                }));
            });
            $('.select2-language').select2({ width: '100%' });
            $('.input-language').each(function() {
                $(this).closest('.config-block').data('translation-language', $(this).val() || '');
            });
            $('.select2-copy-from').select2({ width: '100%' });
            $('.select2-cat').select2({ width: '100%' });
            $('.select2-calendar').select2({ width: '100%' });
            $('.select2-freq').select2({ width: '100%' });
            $('.select2-foltpl').select2({ width: '100%' });
            $('.select2-fbr').select2({ width: '100%' });
            $('.select2-soltpl').select2({ width: '100%' });
            $('.select2-soltype').select2({ width: '100%' });
            $('.select2-itemtype').select2({ width: '100%' });
            $('.select2-event').select2({ width: '100%' });
            $('.select2-tpl').select2({ width: '100%' });
            $('.select2-target').select2({ width: '100%' });
            $('.select2-exclusion').select2({ width: '100%' });
            initializeIllustrationPickers();
        });
        </script>";

        return true;
    }

    public static function sanitizeIllustration($value): string {
        $value = trim((string)$value);
        if ($value === '') {
            return 'request-service';
        }
        if (str_starts_with($value, 'custom:')) {
            $manager = new IllustrationManager();
            if (method_exists($manager, 'isKnownIllustrationValue')
                && !$manager->isKnownIllustrationValue($value)) {
                return 'request-service';
            }
        }
        return $value;
    }

    private static function renderConfigBlockTemplate($tabnum, $hasContentField, $existingModels, $extraOptions = []) {
        return self::renderConfigBlock($tabnum, $hasContentField, $existingModels, ['name' => '', 'content' => '', 'copy_from' => 0, 'type' => 1, 'itilcategories_id' => 0], -1, $extraOptions, true);
    }

    private static function renderConfigBlock($tabnum, $hasContentField, $existingModels, $config, $idx, $extraOptions = [], $isTemplate = false, $isSingleBlock = false) {
        $display = $isTemplate ? "display: none;" : "";
        $class = "config-block" . ($isTemplate ? " template" : "");

        $name = htmlspecialchars($config['name'] ?? '');
        $contentRaw = $config['content'] ?? '';
        $content = htmlspecialchars($contentRaw);
        $copyFrom = (int)($config['copy_from'] ?? 0);
        $type = (int)($config['type'] ?? 1); // 1 = Incidente, 2 = Requisição
        $itilcategoryId = (int)($config['itilcategories_id'] ?? 0);
        $is_default = (int)($config['is_default'] ?? 0);
        $is_pending_per_default = (int)($config['is_pending_per_default'] ?? 0);
        $calendars_id = (int)($config['calendars_id'] ?? 0);
        $followup_frequency = (int)($config['followup_frequency'] ?? 0);
        $itilfollowuptemplates_id = (int)($config['itilfollowuptemplates_id'] ?? 0);
        $followups_before_resolution = (int)($config['followups_before_resolution'] ?? 0);
        $solutiontemplates_id = (int)($config['solutiontemplates_id'] ?? 0);
        $comment = htmlspecialchars($config['comment'] ?? '');
        $solutiontypes_id = (int)($config['solutiontypes_id'] ?? 0);

        // Variáveis da aba 5
        $is_active = (int)($config['is_active'] ?? 1);
        $itemtype = htmlspecialchars($config['itemtype'] ?? 'Ticket');
        $event = htmlspecialchars($config['event'] ?? 'new');
        $attach_documents = (int)($config['attach_documents'] ?? -2);
        $allow_response = (int)($config['allow_response'] ?? 1);
        $notificationtemplates_id = (int)($config['notificationtemplates_id'] ?? 0);
        $target_val = htmlspecialchars($config['target'] ?? '');
        $exclusion_val = htmlspecialchars($config['exclusion'] ?? '');

        // Variáveis da aba 6
        $descriptionRaw = $config['description'] ?? '';
        $description = htmlspecialchars($descriptionRaw);
        $forms_categories_id = (int)($config['forms_categories_id'] ?? 0);
        $generated_id = (int)($config['generated_id'] ?? 0);

        $html = "<div class='{$class}' style='border: 1px solid #ccc; padding: 15px; margin-bottom: 15px;  {$display}'>";
        $html .= "  <div style='display:flex; justify-content:space-between; margin-bottom:10px;'>";
        $html .= "      <strong>Item de Configuração</strong>";
        if (!$isSingleBlock) {
            $html .= "      <button type='button' class='btn btn-sm btn-danger btn-remove-config' style='color: white !important;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button>";
        }
        $html .= "  </div>";
        $html .= "  <input type='hidden' name='items_generated_id[]' class='input-generated-id' value='{$generated_id}'>";

        // Copiar de... (apenas visível se for template OU for um bloco único)
        $showCopyFrom = ($isTemplate || $isSingleBlock) ? "block" : "none";
        $html .= "  <div style='display: {$showCopyFrom}; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #ddd;'>";
        $html .= "      <label style='display: block; margin-bottom: 5px;  font-weight:bold;'>Copiar de...</label>";
        $html .= "      <select name='items_copy_from[]' class='form-select select2-copy-from' style='width: 100%;' data-tab='{$tabnum}'>";
        $html .= "        <option value='0'>--- Nenhum (Criar Básico) ---</option>";
        foreach ($existingModels as $entityLabel => $entityModels) {
            if ($tabnum == 7) {
                $selected = ($entityLabel == $copyFrom) ? 'selected' : '';
                $html .= "          <option value='" . (int)$entityLabel . "' {$selected}>" . htmlspecialchars($entityModels) . "</option>";
                continue;
            }
            $html .= "        <optgroup label='" . htmlspecialchars((string)$entityLabel, ENT_QUOTES) . "'>";
            foreach ($entityModels as $id => $mName) {
                $selected = ($id == $copyFrom) ? 'selected' : '';
                $html .= "          <option value='{$id}' {$selected}>" . htmlspecialchars(ltrim($mName, '- ')) . "</option>";
            }
            $html .= "        </optgroup>";
        }
        $html .= "      </select>";
        $html .= "  </div>";

        $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
        $html .= "      <div style='flex: 1;'>";
        $html .= "          <label style='display: block; margin-bottom: 5px;  font-weight:bold;'>Nome / Título</label>";
        $html .= "          <input type='text' name='items_name[]' class='form-control input-name' style='width: 100%;' value='{$name}' placeholder='Ex: Nome Padrão do Item'>";
        $html .= "      </div>";
        $html .= "  </div>";

        if ($tabnum == 1) {
            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px;  font-weight:bold;'>Tipo</label>";
            $html .= "          <select name='items_type[]' class='form-select input-type' style='width: 100%;'>";
            $html .= "            <option value='1' " . ($type == 1 ? 'selected' : '') . ">Incidente</option>";
            $html .= "            <option value='2' " . ($type == 2 ? 'selected' : '') . ">Requisição</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 2;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px;  font-weight:bold;'>Categoria ITIL</label>";
            $html .= "          <select name='items_category[]' class='form-select select2-cat input-category' style='width: 100%;'>";
            $html .= "            <option value='0'>--- Nenhuma ---</option>";
            foreach (($extraOptions['categories'] ?? []) as $categoryGroup) {
                $html .= "            <optgroup label='" . htmlspecialchars((string)$categoryGroup['label'], ENT_QUOTES) . "'>";
                foreach ($categoryGroup['items'] as $id => $cName) {
                    $selected = ($id == $itilcategoryId) ? 'selected' : '';
                    $html .= "              <option value='{$id}' {$selected}>" . htmlspecialchars($cName) . "</option>";
                }
                $html .= "            </optgroup>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";
        } elseif ($tabnum == 3) {
            // Campos de SolutionTemplate: Tipo de solução + Comentários
            $html .= "  <div style='margin-bottom: 10px;'>";
            $html .= "      <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Tipo de solução <span class='form-help' data-bs-toggle='tooltip' data-bs-placement='top' data-bs-html='true' data-bs-title='O tipo de solução selecionado será criado na entidade deste setor, mesmo que pertença a outra entidade. Se já existir um tipo com o mesmo nome nessa entidade, ele será reutilizado.'>?</span></label>";
            if (!$isTemplate && class_exists('\SolutionType')) {
                $html .= "      <div class='solutiontype-wrapper'>";
                $html .= \SolutionType::dropdown([
                    'name'    => 'items_solutiontypes_id[]',
                    'value'   => $solutiontypes_id,
                    'display' => false,
                    'width'   => '100%',
                    'comments' => false,
                    'addicon' => false,
                    'rand'    => mt_rand()
                ]);
                $html .= "      </div>";
            } elseif ($isTemplate && class_exists('\SolutionType')) {
                $html .= "      <div class='solutiontype-wrapper'>";
                $html .= "          <input type='hidden' name='items_solutiontypes_id[]' value='0'>";
                $html .= "      </div>";
            } else {
                $html .= "      <select name='items_solutiontypes_id[]' class='form-select select2-soltype input-solutiontypes-id' style='width: 100%;'>";
                $html .= "        <option value='0'>--- Nenhum ---</option>";
                foreach (($extraOptions['solutiontypes'] ?? []) as $stId => $stName) {
                    $sel = ($stId == $solutiontypes_id) ? 'selected' : '';
                    $html .= "        <option value='{$stId}' {$sel}>" . htmlspecialchars($stName) . "</option>";
                }
                $html .= "      </select>";
            }
            $html .= "  </div>";
            $html .= "  <div style='margin-bottom: 10px;'>";
            $html .= "      <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Comentários</label>";
            $html .= "      <textarea name='items_comment[]' class='form-control input-comment' style='width: 100%; height: 60px;'>{$comment}</textarea>";
            $html .= "  </div>";
        } elseif ($tabnum == 4) {
            // Campos de PendingReason
            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Motivo padrão para pendência</label>";
            $html .= "          <select name='items_is_default[]' class='form-select input-is-default' style='width: 100%;'>";
            $html .= "            <option value='0' " . ($is_default == 0 ? 'selected' : '') . ">Não</option>";
            $html .= "            <option value='1' " . ($is_default == 1 ? 'selected' : '') . ">Sim</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Pendente por padrão</label>";
            $html .= "          <select name='items_is_pending_per_default[]' class='form-select input-is-pending-per-default' style='width: 100%;'>";
            $html .= "            <option value='0' " . ($is_pending_per_default == 0 ? 'selected' : '') . ">Não</option>";
            $html .= "            <option value='1' " . ($is_pending_per_default == 1 ? 'selected' : '') . ">Sim</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>&nbsp;<br>Calendário</label>";
            $html .= "          <select name='items_calendars_id[]' class='form-select select2-calendar input-calendars-id' style='width: 100%;'>";
            $html .= "            <option value='0'>--- Nenhum ---</option>";
            foreach (($extraOptions['calendars'] ?? []) as $cid => $cname) {
                $sel = ($cid == $calendars_id) ? 'selected' : '';
                $html .= "            <option value='{$cid}' {$sel}>" . htmlspecialchars($cname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Frequência automática de acompanhamento/solução</label>";
            $html .= "          <select name='items_followup_frequency[]' class='form-select select2-freq input-followup-frequency' style='width: 100%;'>";
            $html .= "            <option value='0'>Desabilitado</option>";
            foreach (($extraOptions['frequencies'] ?? []) as $fid => $fname) {
                $sel = ($fid == $followup_frequency) ? 'selected' : '';
                $html .= "            <option value='{$fid}' {$sel}>" . htmlspecialchars($fname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>&nbsp;<br>Modelo de acompanhamento</label>";
            $html .= "          <select name='items_itilfollowuptemplates_id[]' class='form-select select2-foltpl input-itilfollowuptemplates-id' style='width: 100%;'>";
            $html .= "            <option value='0'>--- Nenhum ---</option>";
            foreach (($extraOptions['itilfollowuptemplates'] ?? []) as $group) {
                $html .= "            <optgroup label='" . htmlspecialchars((string)$group['label'], ENT_QUOTES) . "'>";
                foreach ($group['items'] as $fid => $fname) {
                    $sel = ($fid == $itilfollowuptemplates_id) ? 'selected' : '';
                    $html .= "              <option value='{$fid}' {$sel}>" . htmlspecialchars($fname) . "</option>";
                }
                $html .= "            </optgroup>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Acompanhamentos antes de solução automática</label>";
            $html .= "          <select name='items_followups_before_resolution[]' class='form-select select2-fbr input-followups-before-resolution' style='width: 100%;'>";
            $html .= "            <option value='0'>Desabilitado</option>";
            foreach (($extraOptions['res_limits'] ?? []) as $rid => $rname) {
                $sel = ($rid == $followups_before_resolution) ? 'selected' : '';
                $html .= "            <option value='{$rid}' {$sel}>" . htmlspecialchars($rname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Modelo de solução</label>";
            $html .= "          <select name='items_solutiontemplates_id[]' class='form-select select2-soltpl input-solutiontemplates-id' style='width: 100%;'>";
            $html .= "            <option value='0'>--- Nenhum ---</option>";
            foreach (($extraOptions['solutiontemplates'] ?? []) as $group) {
                $html .= "            <optgroup label='" . htmlspecialchars((string)$group['label'], ENT_QUOTES) . "'>";
                foreach ($group['items'] as $sid => $sname) {
                    $sel = ($sid == $solutiontemplates_id) ? 'selected' : '';
                    $html .= "              <option value='{$sid}' {$sel}>" . htmlspecialchars($sname) . "</option>";
                }
                $html .= "            </optgroup>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div>";
            $html .= "      <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Comentários</label>";
            $html .= "      <textarea name='items_comment[]' class='form-control input-comment' style='width: 100%; height: 60px;'>{$comment}</textarea>";
            $html .= "  </div>";

        } elseif ($tabnum == 7) {
            $html .= "<div class='mb-3'><label class='form-label fw-bold'>Tipo</label><select name='items_itemtype[]' class='form-select select2-itemtype input-itemtype'>";
            foreach ($extraOptions['itemtypes'] ?? [] as $value => $label) {
                $selected = ($value === ($config['itemtype'] ?? 'Ticket')) ? ' selected' : '';
                $html .= "<option value='" . htmlspecialchars($value, ENT_QUOTES) . "'{$selected}>" . htmlspecialchars($label) . "</option>";
            }
            $html .= "</select></div>";
            $html .= "<div class='mb-3'><label class='form-label fw-bold'>" . __('Language') . "</label>";
            global $CFG_GLPI;
            $html .= "<select name='items_language[]' class='form-select select2-language input-language'><option value=''>" . __('Default translation') . "</option>";
            foreach (\Dropdown::getLanguages() as $languageCode => $languageLabel) {
                $selected = ($languageCode === ($config['language'] ?? '')) ? ' selected' : '';
                $html .= "<option value='" . htmlspecialchars($languageCode, ENT_QUOTES) . "'{$selected}>" . htmlspecialchars($languageLabel) . "</option>";
            }
            $html .= "</select>";
            $html .= "</div><div class='mb-3'><label class='form-label fw-bold'>" . __('Subject') . "</label>";
            $html .= "<input type='text' name='items_subject[]' class='form-control input-subject' value='" . htmlspecialchars($config['subject'] ?? '', ENT_QUOTES) . "'></div>";
            $html .= "<div class='mb-3'><label class='form-label fw-bold'>" . __('Email HTML body') . "</label>";
            $htmlValue = $config['content_html'] ?? '';
            if ($isTemplate) {
                $html .= "<textarea name='items_content_html[]' class='form-control input-content-html' rows='15'></textarea>";
            } else {
                $html .= "<div class='input-html-wrapper richtext-pending' data-field-name='items_content_html[]' data-field-value='" . base64_encode($htmlValue) . "'><textarea name='items_content_html[]' rows='15'>" . htmlspecialchars($htmlValue) . "</textarea></div>";
            }
            $translations = htmlspecialchars(json_encode((object)($config['translations'] ?? [])), ENT_QUOTES);
            $html .= "</div><input type='hidden' name='items_translations[]' class='input-translations' value='{$translations}'>";
            $html .= "<input type='hidden' name='items_content_text[]' class='input-content-text' value='" . htmlspecialchars($config['content_text'] ?? '', ENT_QUOTES) . "'>";
            $help = htmlspecialchars(__('Campo somente leitura: mostra as notificações desta entidade associadas a este modelo em Notificações > Padrão (Modelo de Notificação). Salve as notificações para atualizar a associação.', 'glpinewentity'), ENT_QUOTES);
            $html .= "<div class='mb-3'><label class='form-label fw-bold'>Notificação <span class='form-help' data-bs-toggle='tooltip' data-bs-title='{$help}'>?</span></label>";
            $html .= "<input type='text' class='form-control input-notification-names' readonly value='" . htmlspecialchars($config['notification_names'] ?? '', ENT_QUOTES) . "'></div>";
        } elseif ($tabnum == 5) {
            // Campos de Notification
            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Ativo</label>";
            $html .= "          <select name='items_is_active[]' class='form-select input-is-active' style='width: 100%;'>";
            $html .= "            <option value='0' " . ($is_active == 0 ? 'selected' : '') . ">Não</option>";
            $html .= "            <option value='1' " . ($is_active == 1 ? 'selected' : '') . ">Sim</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Tipo</label>";
            $html .= "          <select name='items_itemtype[]' class='form-select select2-itemtype input-itemtype' style='width: 100%;'>";
            foreach (($extraOptions['itemtypes'] ?? []) as $it => $itname) {
                $sel = ($it == $itemtype) ? 'selected' : '';
                $html .= "            <option value='{$it}' {$sel}>" . htmlspecialchars($itname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Evento</label>";
            $html .= "          <select name='items_event[]' class='form-select select2-event input-event' style='width: 100%;'>";
            foreach (($extraOptions['events'] ?? []) as $ev => $evname) {
                $sel = ($ev == $event) ? 'selected' : '';
                $html .= "            <option value='{$ev}' {$sel}>" . htmlspecialchars($evname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Padrão (Modelo de Notificação)</label>";
            $html .= "          <select name='items_notificationtemplates_id[]' class='form-select select2-tpl input-notificationtemplates-id' style='width: 100%;'>";
            $html .= "            <option value='0'>--- Padrão da Origem ---</option>";
            foreach (($extraOptions['templates'] ?? []) as $tid => $tname) {
                $sel = ($tid == $notificationtemplates_id) ? 'selected' : '';
                $html .= "            <option value='{$tid}' {$sel}>" . htmlspecialchars($tname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Adicionar documentos</label>";
            $html .= "          <select name='items_attach_documents[]' class='form-select input-attach-documents' style='width: 100%;'>";
            $html .= "            <option value='-2' " . ($attach_documents == -2 ? 'selected' : '') . ">Usar configuração global</option>";
            $html .= "            <option value='0' " . ($attach_documents == 0 ? 'selected' : '') . ">Nenhum documento</option>";
            $html .= "            <option value='1' " . ($attach_documents == 1 ? 'selected' : '') . ">Todos os documentos</option>";
            $html .= "            <option value='2' " . ($attach_documents == 2 ? 'selected' : '') . ">Somente documentos relacionados ao item que aciona o evento</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Permitir resposta</label>";
            $html .= "          <select name='items_allow_response[]' class='form-select input-allow-response' style='width: 100%;'>";
            $html .= "            <option value='0' " . ($allow_response == 0 ? 'selected' : '') . ">Não</option>";
            $html .= "            <option value='1' " . ($allow_response == 1 ? 'selected' : '') . ">Sim</option>";
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div style='display: flex; gap: 15px; align-items: flex-start; margin-bottom: 10px;'>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Destinatário</label>";
            $html .= "          <select name='items_target[]' class='form-select select2-target input-target' style='width: 100%;'>";
            $html .= "            <option value=''>--- Nenhum ---</option>";
            foreach (($extraOptions['all_targets'] ?? []) as $tkey => $tname) {
                $sel = ($tkey == $target_val) ? 'selected' : '';
                $html .= "            <option value='{$tkey}' {$sel}>" . htmlspecialchars($tname) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "      <div style='flex: 1;'>";
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Exclusão</label>";
            $html .= "          <select name='items_exclusion[]' class='form-select select2-exclusion input-exclusion' style='width: 100%;'>";
            $html .= "            <option value=''>--- Nenhuma ---</option>";
            foreach (($extraOptions['all_exclusions'] ?? []) as $ekey => $ename) {
                $sel = ($ekey == $exclusion_val) ? 'selected' : '';
                $html .= "            <option value='{$ekey}' {$sel}>" . htmlspecialchars($ename) . "</option>";
            }
            $html .= "          </select>";
            $html .= "      </div>";
            $html .= "  </div>";

            $html .= "  <div>";
            $html .= "      <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Comentários</label>";
            $html .= "      <textarea name='items_comment[]' class='form-control input-comment' style='width: 100%; height: 60px;'>{$comment}</textarea>";
            $html .= "  </div>";

        } elseif ($tabnum == 6) {
            $is_active = $config['is_active'] ?? 1;

            $html .= "  <div style='margin-bottom: 10px;'>";
            $html .= "      <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Ativo</label>";
            $html .= "      <select name='items_is_active[]' class='form-select input-is-active' style='width: 100%;'>";
            $html .= "          <option value='1' " . ($is_active == 1 ? 'selected' : '') . ">Sim</option>";
            $html .= "          <option value='0' " . ($is_active == 0 ? 'selected' : '') . ">Não</option>";
            $html .= "      </select>";
            $html .= "  </div>";

            $html .= "  <div style='margin-bottom: 10px;'>";
            if (!$isTemplate) {
                // Renderiza o macro usado pelos formulários nativos do GLPI.
                $twig = \Glpi\Application\View\TemplateRenderer::getInstance()->getEnvironment();
                $categoryTemplate = $twig->createTemplate(<<<'TWIG'
{% import 'components/form/fields_macros.html.twig' as fields %}
{{ fields.dropdownField('Glpi\\Form\\Category', 'items_forms_categories_id[]', category_id, 'Configuração do catálogo de serviços - categoria', {'is_horizontal': false, 'full_width': true, 'add_field_class': 'glpinewentity-form-category'}) }}
TWIG);
                $categoryDropdownHtml = $categoryTemplate->render(['category_id' => $forms_categories_id]);
                $html .= "          <div class='form-category-wrapper' style='margin-bottom: 10px;'>" . $categoryDropdownHtml . "</div>";
            } else {
                $html .= "          <div class='form-category-wrapper' style='margin-bottom: 10px;'>";
                $html .= "              <input type='hidden' name='items_forms_categories_id[]' value='0'>";
                $html .= "          </div>";
            }
            $html .= "          <label style='display: block; margin-bottom: 5px; font-weight:bold;'>Configuração do catálogo de serviços - descrição</label>";

            $encodedDescription = base64_encode($descriptionRaw);
            if (!$isTemplate) {
                $html .= "          <div class='input-description-wrapper richtext-pending' data-field-name='items_description[]' data-field-value='{$encodedDescription}'>";
                $html .= "              <textarea name='items_description[]' class='form-control input-description' style='width: 100%; height: 80px;'>{$description}</textarea>";
                $html .= "          </div>";
            } else {
                $html .= "          <textarea name='items_description[]' class='form-control input-description' style='width: 100%; height: 80px;'>{$description}</textarea>";
            }
            $html .= "      </div>";

            $illustration = self::sanitizeIllustration($config['illustration'] ?? $config['icon'] ?? '');
            $illustration = htmlspecialchars($illustration, ENT_QUOTES, 'UTF-8');

            $twig_code = "{% import 'components/form/fields_macros.html.twig' as fields %}{{ fields.illustrationField('items_illustration[]', illustration_value, 'Ilustração', {'is_horizontal': false, 'full_width': true}) }}";
            $twig = \Glpi\Application\View\TemplateRenderer::getInstance()->getEnvironment();
            $template = $twig->createTemplate($twig_code);
            $illustrationHtml = $template->render(['illustration_value' => $illustration]);

            // Mantém a ilustração em uma linha própria, sem limitar a largura da categoria.
            $html .= "      <div class='illustration-wrapper' style='width: 200px; margin-top: 10px;'>";
            $html .=            $illustrationHtml;
            $html .= "      </div>";
        } else {
            $html .= "  <input type='hidden' name='items_type[]' class='input-type' value='1'>";
            $html .= "  <input type='hidden' name='items_category[]' class='input-category' value='0'>";
        }

        // Para tab 6, o $hasContentField deve ser false na lógica base, mas garantimos que não imprima textarea de content
        if ($hasContentField && $tabnum != 6) {
            $html .= "  <div>";
            $html .= "      <label style='display: block; margin-bottom: 5px;  font-weight:bold;'>Conteúdo / Texto Base</label>";
            if (in_array($tabnum, [1, 2, 3]) && !$isTemplate) {
                // Blocos visíveis: renderiza textarea simples com marcador para inicialização AJAX do TinyMCE
                // (Não podemos usar Html::textarea com enable_richtext aqui porque o script inline
                //  do TinyMCE quebra quando o conteúdo da aba é carregado via AJAX/DOMEval do jQuery)
                $encodedContent = base64_encode($contentRaw);
                $html .= "      <div class='input-content-wrapper richtext-pending' data-field-name='items_content[]' data-field-value='{$encodedContent}'>";
                $html .= "          <textarea name='items_content[]' class='form-control input-content' style='width: 100%; height: 80px;'>{$content}</textarea>";
                $html .= "      </div>";
            } elseif (in_array($tabnum, [1, 2, 3]) && $isTemplate) {
                // Template oculto: textarea simples (TinyMCE será inicializado via JS ao clonar)
                $html .= "      <textarea name='items_content[]' class='form-control input-content' style='width: 100%; height: 80px;' placeholder='Texto padrão para este item.'>{$content}</textarea>";
            } else {
                $html .= "      <textarea name='items_content[]' class='form-control input-content' style='width: 100%; height: 60px;' placeholder='Texto padrão para este item.'>{$content}</textarea>";
            }
            $html .= "  </div>";
        } else {
            $html .= "      <input type='hidden' name='items_content[]' class='input-content' value=''>";
        }

        $html .= "</div>";
        return $html;
    }

    public function showForm($ID, array $options = []) {
        global $CFG_GLPI, $DB;
        $sectorId = $ID;
        $isEdit = ($ID > 0);
        $sectorObj = $this;
        $draftKey = 'plugin_glpinewentity_wizard_drafts';
        $tokenKey = 'plugin_glpinewentity_wizard_draft_tokens';
        $wizardDraft = $_SESSION[$draftKey][(int)$ID] ?? null;
        if (!$isEdit) {
            $token = $_GET['draft'] ?? null;
            $expected = $_SESSION[$tokenKey][0] ?? null;
            if (!is_string($token) || !is_string($expected) || !hash_equals($expected, $token)) {
                $wizardDraft = null;
            }
            unset($_SESSION[$draftKey][0], $_SESSION[$tokenKey][0]);
        }

        if ($isEdit) {
            // A edição continua usando a validação padrão do registro existente.
            $this->initForm($ID, $options);
        } else {
            // A inclusão é um wizard próprio e já é protegida pelo direito do plugin.
            // Evita que o GLPI exija CREATE no registro auxiliar antes de exibir o formulário.
            $this->getEmpty();
        }

        require_once __DIR__ . '/TransferBridge.php';
        $transferActive = TransferBridge::active();
        $transferSelectedGroups = $transferActive ? TransferBridge::selectedGroups() : [];
        $def_sector_name = '';
        $def_sector_abbr = '';
        $def_parent_entity = 0;
        $def_category_names = '';
        $def_subgroups = [];
        $defaultProfileIds = [];
        // A inclusão usa a mesma estrutura consumida pela edição ao montar os perfis.
        $def_profiles = [
            'admin' => ['id' => 0, 'emails' => []],
            'support' => ['id' => 0, 'emails' => []],
            'custom' => []
        ];

        if ($isEdit) {
            $meta = json_decode($sectorObj->fields['metadata'], true) ?: [];
            $defaultProfileIds = array_key_exists('default_profile_ids', $meta)
                ? (is_array($meta['default_profile_ids']) ? array_map('intval', $meta['default_profile_ids']) : [])
                : [(int)($meta['default_profile_id'] ?? 0)];
            $def_sector_name = $sectorObj->fields['sector_name'];
            $def_sector_abbr = $sectorObj->fields['sector_abbr'];
            $def_parent_entity = $sectorObj->fields['entities_id'];

            // Reconstruir subgrupos e técnicos a partir do banco (live)
            $def_subgroups = [];
            $live_success = false;
            if (!empty($meta['entity_id'])) {
                global $DB;
                $parentGroupIter = $DB->request([
                    'SELECT' => ['id', 'groups_id'],
                    'FROM'   => 'glpi_groups',
                    'WHERE'  => [
                        'entities_id' => $meta['entity_id']
                    ]
                ]);

                $parentGroupId = 0;
                foreach ($parentGroupIter as $row) {
                    if (empty($row['groups_id'])) {
                        $parentGroupId = $row['id'];
                        break;
                    }
                }

                if ($parentGroupId > 0) {
                    $def_subgroups[] = ['id' => $parentGroupId, 'name' => '', 'techs' => []]; // Bloco Pai

                    $subgroupsIter = $DB->request([
                        'SELECT' => ['id', 'name', 'groups_id'],
                        'FROM'   => 'glpi_groups',
                        'WHERE'  => [
                            'entities_id' => $meta['entity_id'],
                            'id' => ['<>', $parentGroupId],
                            'is_assign' => 1
                        ],
                        'ORDER'  => 'id ASC'
                    ]);

                    $sgMap = [$parentGroupId => '-1']; // group_id => índice no form (0-based)
                    $formIdx = 0;

                    $rows = [];
                    foreach ($subgroupsIter as $row) {
                        $rows[] = $row;
                    }

                    foreach ($rows as $row) {
                        // Se a view nativa mostra nomes certos mas tem um prefixo ou algo assim, pegamos o nome real
                        $def_subgroups[] = ['id' => (int)$row['id'], 'name' => $row['name'], 'techs' => [], 'parent' => '-1'];
                        $sgMap[$row['id']] = (string)$formIdx++;
                    }

                    foreach ($rows as $row) {
                        $myFormIdx = (int)$sgMap[$row['id']];
                        $myArrayIdx = $myFormIdx + 1; // o índice 0 de $def_subgroups é o pai
                        $parentGlpiId = $row['groups_id'];
                        if (isset($sgMap[$parentGlpiId])) {
                            if ($parentGlpiId == $parentGroupId) {
                                $def_subgroups[$myArrayIdx]['parent'] = '-1';
                            } else {
                                $def_subgroups[$myArrayIdx]['parent'] = (string)$sgMap[$parentGlpiId];
                            }
                        }
                    }

                    // Buscar emails dos técnicos
                    $allGroupIds = array_keys($sgMap);
                    $techsIter = $DB->request([
                        'SELECT' => ['glpi_groups_users.groups_id', 'glpi_useremails.email'],
                        'FROM'   => 'glpi_groups_users',
                        'INNER JOIN' => [
                            'glpi_useremails' => [
                                'ON' => [
                                    'glpi_groups_users' => 'users_id',
                                    'glpi_useremails'   => 'users_id'
                                ]
                            ]
                        ],
                        'WHERE'  => [
                            'glpi_groups_users.groups_id' => $allGroupIds
                        ]
                    ]);

                    foreach ($techsIter as $row) {
                        $gId = $row['groups_id'];
                        if (isset($sgMap[$gId])) {
                            $formIdxOrRoot = (int)$sgMap[$gId];
                            $arrayIdx = $formIdxOrRoot === -1 ? 0 : $formIdxOrRoot + 1;
                            $def_subgroups[$arrayIdx]['techs'][] = $row['email'];
                        }
                    }
                    $live_success = true;
                }
            }

            // Fallback para metadata antiga se a query live falhar ou não houver entidade criada
            if (!$live_success && !empty($meta['groups'])) {
                foreach ($meta['groups'] as $g) {
                    $gName = $g['name'];
                    $isParent = (strpos($gName, '(' . $sectorObj->fields['sector_abbr'] . ')') !== false);
                    $sgName = $isParent ? '' : $gName;
                    $def_subgroups[] = [
                        'name' => $sgName,
                        'techs' => [],
                        'parent' => '-1'
                    ];
                }

                if (!empty($meta['technicians'])) {
                    foreach ($meta['technicians'] as $tech) {
                        $parts = explode(' -> ', $tech['email']);
                        $email = trim($parts[0]);
                        $groupTarget = trim($parts[1] ?? '');

                        foreach ($def_subgroups as &$sg) {
                            if (($groupTarget === 'Pai' && $sg['name'] === '') || ($groupTarget !== 'Pai' && $sg['name'] === $groupTarget)) {
                                $sg['techs'][] = $email;
                                break;
                            }
                        }
                        unset($sg);
                    }
                }
            }

            foreach ($def_subgroups as &$sg) {
                $sg['techs'] = implode("\n", array_unique($sg['techs']));
            }
            unset($sg); // IMPORTANTE: quebra a referência para evitar corrupção no próximo foreach

            // Se por acaso vier vazio, garante pelo menos um bloco
            if (empty($def_subgroups)) {
                $def_subgroups[0] = ['name' => '', 'techs' => ''];
            }


            // Reconstruir categorias a partir do banco para manter a hierarquia com hífens
            $def_category_names = !empty($meta['entity_id'])
                ? Wizard::getCategoryTreeText((int)$meta['entity_id'])
                : '';

            // Fallback caso a entidade não tenha sido criada ou não tenha categorias no DB
            if ($def_category_names === '' && !empty($meta['categories'])) {
                $def_category_names = implode("\n", array_column($meta['categories'], 'name'));
            }

            // Reconstruir Perfis (Buscando diretamente do banco para a entidade criada)
            if (!empty($meta['entity_id'])) {
                global $DB;
                $pu_iterator = $DB->request([
                    'SELECT' => [
                        'glpi_profiles_users.profiles_id',
                        'glpi_useremails.email',
                        'glpi_profiles.name AS profile_name'
                    ],
                    'FROM'   => 'glpi_profiles_users',
                    'INNER JOIN' => [
                        'glpi_useremails' => [
                            'ON' => [
                                'glpi_profiles_users' => 'users_id',
                                'glpi_useremails' => 'users_id'
                            ]
                        ],
                        'glpi_profiles' => [
                            'ON' => [
                                'glpi_profiles_users' => 'profiles_id',
                                'glpi_profiles' => 'id'
                            ]
                        ]
                    ],
                    'WHERE'  => [
                        'glpi_profiles_users.entities_id' => $meta['entity_id']
                    ]
                ]);

                $profile_map = [];
                foreach ($pu_iterator as $row) {
                    $pid = $row['profiles_id'];
                    $pname = $row['profile_name'];
                    $email = $row['email'];

                    if (!isset($profile_map[$pid])) {
                        if (str_ends_with($pname, ' - Admin')) {
                            $profile_map[$pid] = 'admin';
                        } elseif (str_ends_with($pname, ' - Atendimento')) {
                            $profile_map[$pid] = 'support';
                        } else {
                            $def_profiles['custom'][] = [
                                'id' => $pid,
                                'name' => $pname,
                                'emails' => []
                            ];
                            $profile_map[$pid] = 'custom_' . (count($def_profiles['custom']) - 1);
                        }
                    }

                    $map_key = $profile_map[$pid];
                    if (str_starts_with($map_key, 'custom_')) {
                        $idx = (int)str_replace('custom_', '', $map_key);
                        $def_profiles['custom'][$idx]['emails'][] = $email;
                    } else {
                        $def_profiles[$map_key]['emails'][] = $email;
                        $def_profiles[$map_key]['id'] = $pid;
                    }
                }
            }
        }

        // -----------------------------------------------------------------------
        // RENDERIZAÇÃO DA PÁGINA
        // -----------------------------------------------------------------------


        global $CFG_GLPI;
        $form_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/front/sector.form.php';
        $ajax_user_email_url = $CFG_GLPI['root_doc'] . \Plugin::getPhpDir('glpinewentity', false) . '/ajax/search_user_emails.php';

        echo "<div class='center' style='margin-top: 20px;'>";
        echo "<style>
        .tab_cadre_fixe td {
            vertical-align: top !important;
        }
        .tab_cadre_fixe td:not([style*=\"padding: 0\"]) {
            padding-top: 15px !important;
            padding-bottom: 15px !important;
        }
        /* Remove o limite legado do GLPI que corta as combos (Select2) do wizard. */
        .tab_cadre_fixe .select2-container .select2-selection.select2-selection--single,
        .tab_cadre_fixe .select2-container {
            max-width: none !important;
        }
        /* Afastar texto da aba da borda direita */
        .glpi-tabs .nav-item .nav-link {
            padding-right: 20px !important;
        }
        </style>";

        // =====================================================================
        // FORMULÁRIO WIZARD
        // =====================================================================

        echo "<form method='post' action='" . $form_url . "' id='form_wizard' data-track-changes='true' data-glpinewentity-track='true' data-email-search-url='" . htmlspecialchars($ajax_user_email_url, ENT_QUOTES) . "'>";
        echo "<input type='hidden' name='_glpi_csrf_token' value='" . \Session::getNewCSRFToken() . "'>";
        echo "<input type='hidden' name='process_wizard' value='1'>";
        if ($isEdit) {
            echo "<input type='hidden' name='id' value='{$sectorId}'>";
        }

        // ── Título Principal ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2' style='font-size: 1.2em;'>";
        echo "Nova Entidade para Central de Serviços";
        echo "</th></tr>";
        echo "</table>";

        echo "<hr style='width: 750px; border-top: 3px solid; opacity: 0.2; margin: 20px auto 10px auto;'>";

        // ── Bloco 1: Dados da Entidade ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2'><i class='fas fa-building' style='margin-right: 5px;'></i> Dados da Entidade</th></tr>";

        // Entidade-Pai (dropdown nativo do GLPI)
        echo "<tr class='tab_bg_1'>";
        echo "      <td style='width: 35%;'>Entidade-Pai <span style='color:red;'>*</span></td>";
        echo "      <td>";
        Entity::dropdown([
            'name'  => 'parent_entity',
            'value' => isset($wizardDraft['parent_entity']) ? (int)$wizardDraft['parent_entity'] : $def_parent_entity,
            'width' => '100%',
        ]);
        echo "          <br><small class='text-muted'>Selecione sob qual entidade o novo setor será criado.</small>";
        echo "      </td>";
        echo "</tr>";

        // Nome do Setor
        echo "<tr class='tab_bg_1'>";
        echo "<td>Nome do Setor <span style='color:red;'>*</span></td>";
        echo "<td>";
        echo "<input type='text' name='sector_name' class='form-control' style='width: 100%;' placeholder='Ex: Departamento de Computação' value='" . htmlspecialchars($def_sector_name) . "' required>";
        echo "</td>";
        echo "</tr>";

        // Sigla
        echo "<tr class='tab_bg_1'>";
        echo "<td>Sigla <span style='color:red;'>*</span></td>";
        echo "<td>";
        echo "<input type='text' name='sector_abbr' class='form-control' style='width: 100%;' placeholder='Ex: DC' value='" . htmlspecialchars($def_sector_abbr) . "' maxlength='20' required>";
        echo "<small class='text-muted' style='display: block; margin-top: 2px;'>A entidade será criada com o mesmo nome da sigla.</small>";
        echo "</td>";
        echo "</tr>";
        if ($transferActive) {
            echo "<tr class='tab_bg_1'><td colspan='2'>";
            echo self::renderTransferSwitch('transfer_entity', 'Permitir transferência de chamados para esta entidade', !$isEdit || TransferBridge::entityEnabled((int)($meta['entity_id'] ?? 0)));
            echo "</td></tr>";
        }

        echo "</table>";

        echo "<hr style='width: 750px; border-top: 3px solid; opacity: 0.2; margin: 20px auto 10px auto;'>";

        // ── Bloco 2: Perfis ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2'><i class='fas fa-id-card' style='margin-right: 5px;'></i> Perfis</th></tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td colspan='2' style='padding: 15px;'>";

        // Carregar lista de perfis do banco
        $profiles = [];
        $profile_obj = new Profile();
        foreach ($profile_obj->find([], ['name']) as $p) {
            $profiles[$p['id']] = $p['name'];
        }

        echo "<div id='perfis-padrao-section'>";

        // Admin
        $adminId = (int)($def_profiles['admin']['id'] ?? 0);
        if (!$isEdit || $adminId > 0 || isset($wizardDraft['copy_profile_admin'])) {
        echo "<div class='profile-block standard-profile-block' data-existing-profile-id='" . ($adminId ?: '') . "' data-existing-profile-name='" . htmlspecialchars($def_sector_abbr . ' - Admin', ENT_QUOTES) . "' style='display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; border-bottom: 1px dashed #ccc; padding-bottom: 10px;'>";
        echo "  <div style='display:flex; justify-content:space-between;'><strong>Administrador da Entidade</strong><button type='button' class='btn btn-sm btn-danger btn-remove-profile' style='color: white !important;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button></div>";
        echo "  <div style='display: flex; gap: 10px;'>";
        echo "    <div style='flex: 1;'>";
        echo "      <label style='display: block; margin-bottom: 5px; '>Perfil Padrão</label>";
        $adminVal = $def_sector_abbr ? htmlspecialchars($def_sector_abbr) . ' - Admin' : '';
        echo "      <input type='text' id='profile_admin' name='profiles_default[0]' class='form-control' style='width: 100%; border: none; ' readonly value='{$adminVal}'>";
        echo "    </div>";
        if ($adminId > 0) {
            echo "    <input type='hidden' name='copy_profile_admin' class='profile-source' value='{$adminId}'>";
        } else {
            echo "    <div style='flex: 1;'>";
            echo "      <label style='display: block; margin-bottom: 5px; '>Copiar de...</label>";
            echo "      <select name='copy_profile_admin' class='form-select profile-select2 profile-source' style='width: 100%;'>";
            echo "        <option value='0'>-----</option>";
            foreach ($profiles as $pid => $pname) {
                $selected = (strpos($pname, '[Padrão] Admin') !== false) ? 'selected' : '';
                echo "        <option value='{$pid}' {$selected}>" . htmlspecialchars($pname) . "</option>";
            }
            echo "      </select>";
            echo "    </div>";
        }
        echo "  </div>";
        echo "  <div>";
        echo "    <label style='display: block; margin-bottom: 5px;  font-size: 0.9em;'>Usuários a serem vinculados neste perfil (E-mails)</label>";
        $adminEmails = htmlspecialchars(implode("\n", $def_profiles['admin']['emails'] ?? []), ENT_QUOTES);
        echo "    <input type='hidden' name='users_profile_admin' class='email-values' value='{$adminEmails}'>";
        echo "    <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione usuários cadastrados no GLPI'></select>";
        echo self::renderDefaultProfileSwitch('admin', $adminId > 0 && in_array($adminId, $defaultProfileIds, true));
        echo self::renderTransferProfile('admin', $adminId);
        echo "  </div>";
        echo "</div>";

        }

        // Atendimento
        $supportId = (int)($def_profiles['support']['id'] ?? 0);
        if (!$isEdit || $supportId > 0 || isset($wizardDraft['copy_profile_support'])) {
        echo "<div class='profile-block standard-profile-block' data-existing-profile-id='" . ($supportId ?: '') . "' data-existing-profile-name='" . htmlspecialchars($def_sector_abbr . ' - Atendimento', ENT_QUOTES) . "' style='display: flex; flex-direction: column; gap: 10px; border-bottom: 1px dashed #ccc; padding-bottom: 10px;'>";
        echo "  <div style='display:flex; justify-content:space-between;'><strong>Atendente da Entidade</strong><button type='button' class='btn btn-sm btn-danger btn-remove-profile' style='color: white !important;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button></div>";
        echo "  <div style='display: flex; gap: 10px;'>";
        echo "    <div style='flex: 1;'>";
        echo "      <label style='display: block; margin-bottom: 5px; '>Perfil Padrão</label>";
        $supportVal = $def_sector_abbr ? htmlspecialchars($def_sector_abbr) . ' - Atendimento' : '';
        echo "      <input type='text' id='profile_support' name='profiles_default[1]' class='form-control' style='width: 100%; border: none; ' readonly value='{$supportVal}'>";
        echo "    </div>";
        if ($supportId > 0) {
            echo "    <input type='hidden' name='copy_profile_support' class='profile-source' value='{$supportId}'>";
        } else {
            echo "    <div style='flex: 1;'>";
            echo "      <label style='display: block; margin-bottom: 5px; '>Copiar de...</label>";
            echo "      <select name='copy_profile_support' class='form-select profile-select2 profile-source' style='width: 100%;'>";
            echo "        <option value='0'>-----</option>";
            foreach ($profiles as $pid => $pname) {
                $selected = (strpos($pname, '[Padrão] Atendimento') !== false) ? 'selected' : '';
                echo "        <option value='{$pid}' {$selected}>" . htmlspecialchars($pname) . "</option>";
            }
            echo "      </select>";
            echo "    </div>";
        }
        echo "  </div>";
        echo "  <div>";
        echo "    <label style='display: block; margin-bottom: 5px;  font-size: 0.9em;'>Usuários a serem vinculados neste perfil (E-mails)</label>";
        $supportEmails = htmlspecialchars(implode("\n", $def_profiles['support']['emails'] ?? []), ENT_QUOTES);
        echo "    <input type='hidden' name='users_profile_support' class='email-values' value='{$supportEmails}'>";
        echo "    <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione usuários cadastrados no GLPI'></select>";
        echo self::renderDefaultProfileSwitch('support', $supportId > 0 && in_array($supportId, $defaultProfileIds, true));
        echo self::renderTransferProfile('support', $supportId);
        echo "  </div>";
        echo "</div>";

        }
        echo "</div>"; // fecha #perfis-padrao-section

        echo "<small class='text-muted' style='display: block; margin-top: 8px;'>Os 'Perfis Padrão' são criados automaticamente com base na SIGLA, mas você pode adicionar um novo em 'Adicionar Perfil'.</small>";
        echo "</td>";
        echo "</tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td colspan='2' style='padding: 0;'>";
        echo "<div id='removed-profiles'></div>";
        echo "<div id='profiles-container'>";

        // Template oculto para adicionar perfis customizados
        echo "<div class='profile-block template' style='border: 1px solid #ccc; padding: 10px; margin: 10px;  display: none;'>";
        echo "  <div style='display:flex; justify-content:space-between; margin-bottom:10px;'>";
        echo "      <strong>Perfil Adicional</strong>";
        echo "      <button type='button' class='btn btn-sm btn-danger btn-remove-profile' style='color: white !important;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button>";
        echo "  </div>";
        echo "  <div style='display: flex; gap: 10px; align-items: flex-start;'>";
        echo "      <div style='flex: 1;'>";
        echo "          <label style='display: block; margin-bottom: 5px; '>Nome do Perfil</label>";
        echo "          <input type='text' class='form-control profile-input' style='width: 100%;' placeholder='Ex: SIGLA - Coordenador'>";
        echo "      </div>";
        echo "      <div style='flex: 1;'>";
        echo "          <label style='display: block; margin-bottom: 5px; '>Copiar de...</label>";
        echo "          <select class='form-select profile-select2 profile-source' style='width: 100%;'>";
        echo "            <option value='0'>-----</option>";
        foreach ($profiles as $pid => $pname) {
            echo "            <option value='{$pid}'>" . htmlspecialchars($pname) . "</option>";
        }
        echo "          </select>";
        echo "      </div>";
        echo "  </div>";
        echo "  <div style='margin-top: 10px;'>";
        echo "      <label style='display: block; margin-bottom: 5px;  font-size: 0.9em;'>Usuários a serem vinculados neste perfil (E-mails)</label>";
        echo "      <input type='hidden' class='email-values profile-users-input' value=''>";
        echo "      <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione usuários cadastrados no GLPI'></select>";
        echo self::renderDefaultProfileSwitch('', false, true);
        echo str_replace("type='checkbox'", "type='checkbox' disabled", self::renderTransferProfile(''));
        echo "  </div>";
        echo "</div>";

        // Renderiza perfis customizados existentes na edição
        if (!empty($def_profiles['custom'])) {
            foreach ($def_profiles['custom'] as $customIndex => $cProf) {
                $cEmails = htmlspecialchars(implode("\n", $cProf['emails'] ?? []), ENT_QUOTES);
                $cId = $cProf['id'];

                echo "<div class='profile-block' data-existing-profile-id='" . (int)$cId . "' data-existing-profile-name='" . htmlspecialchars($cProf['name'], ENT_QUOTES) . "' style='border: 1px solid #ccc; padding: 10px; margin: 10px; '>";
                echo "  <div style='display:flex; justify-content:space-between; margin-bottom:10px;'>";
                echo "      <strong>Perfil Adicional</strong>";
                echo "      <button type='button' class='btn btn-sm btn-danger btn-remove-profile' style='color: white !important;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button>";
                echo "  </div>";
                echo "  <div style='display: flex; gap: 10px; align-items: flex-start;'>";
                echo "      <div style='flex: 1;'>";
                echo "          <label style='display: block; margin-bottom: 5px; '>Nome do Perfil</label>";
                echo "          <input type='text' class='form-control profile-input' name='name_profile_custom[]' style='width: 100%;' placeholder='Ex: SIGLA - Coordenador' value='" . htmlspecialchars($cProf['name']) . "'>";
                echo "      </div>";
                echo "      <input type='hidden' name='copy_profile_custom[]' class='profile-source' value='" . (int)$cId . "'>";
                echo "  </div>";
                echo "  <div style='margin-top: 10px;'>";
                echo "      <label style='display: block; margin-bottom: 5px;  font-size: 0.9em;'>Usuários a serem vinculados neste perfil (E-mails)</label>";
                echo "      <input type='hidden' name='users_profile_custom[]' class='email-values profile-users-input' value='{$cEmails}'>";
                echo "      <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione usuários cadastrados no GLPI'></select>";
                echo self::renderDefaultProfileSwitch('custom:' . $customIndex, in_array((int)$cId, $defaultProfileIds, true));
                echo self::renderTransferProfile('custom:' . $customIndex, (int)$cId);
                echo "  </div>";
                echo "</div>";
            }
        }

        echo "</div>";
        echo "<div style='padding: 0 10px 10px 10px;'>";
        echo "<button type='button' class='btn btn-success btn-sm' style='color: white !important;' id='btn-add-profile'><i class='fas fa-plus' style='margin-right: 5px;'></i> Adicionar Perfil</button>";
        echo "</div>";
        echo "</td>";
        echo "</tr>";

        echo "</table>";

        echo "<hr style='width: 750px; border-top: 3px solid; opacity: 0.2; margin: 20px auto 10px auto;'>";


        // ── Bloco 3: Grupos e Técnicos Atendentes ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2'><i class='fas fa-users-cog' style='margin-right: 5px;'></i> Grupos e Técnicos Atendentes</th></tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td colspan='2' style='padding: 0;'>";
        echo "<div id='subgroups-container'>";

        if (empty($def_subgroups) || count($def_subgroups) <= 1) {
            // Se não tem subgrupos, ou só tem o pai (índice 0), renderiza 1 bloco vazio
            $sg0Name = htmlspecialchars($def_subgroups[0]['name'] ?? '');
            $sg0Transfer = !$isEdit || in_array((int)($def_subgroups[0]['id'] ?? $meta['groups'][0]['id'] ?? 0), $transferSelectedGroups, true);
            $sg0Techs = htmlspecialchars($def_subgroups[0]['techs'] ?? '', ENT_QUOTES);

            echo "<div class='subgroup-block' style='border: 1px solid #ccc; padding: 10px; margin: 10px; '>";
            echo "  <div style='display:flex; justify-content:space-between; margin-bottom:10px;'>";
            echo "      <strong>Subgrupo <span class='sg-index'>1</span></strong>";
            echo "      <button type='button' class='btn btn-sm btn-danger btn-remove-subgroup' style='color: white !important;' style='display:none;'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button>";
            echo "  </div>";
            echo "  <div style='margin-bottom: 10px;'>";
            echo "      <label>Nome do Subgrupo</label>";
            echo "      <input type='text' name='subgroups[0][name]' class='form-control sg-name-input' style='width: 100%;' value='" . $sg0Name . "' placeholder='Ex: Suporte Nível 1 (Deixe em branco para alocar no Grupo Pai)'>";
            echo "  </div>";
            echo "  <div style='margin-bottom: 10px;'>";
            echo "      <label>Grupo Pai</label>";
            echo "      <div class='parent-wrapper'>";
            echo "          <input type='text' class='form-control' value='(SIGLA)' readonly>";
            echo "          <input type='hidden' name='subgroups[0][parent]' value='-1'>";
            echo "      </div>";
            echo "  </div>";
            echo "  <div>";
            echo "      <label>E-mails dos Técnicos Atendentes</label>";
            echo "      <input type='hidden' name='subgroups[0][techs]' class='email-values' value='" . $sg0Techs . "'>";
            echo "      <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione técnicos cadastrados no GLPI'></select>";
            echo "      <small class='text-muted' style='display: block; margin-top: 2px;'>Devem estar cadastrados no GLPI. Se informar um subgrupo, os técnicos irão EXCLUSIVAMENTE para ele. Senão, irão para o Grupo Pai <strong>({SIGLA})</strong>.</small>";
            echo self::renderTransferSwitch('subgroups[0][transfer]', 'Permitir que os membros deste subgrupo visualizem chamados transferidos', $sg0Transfer, 'group-transfer-switch');
            echo "  </div>";
            echo "</div>";
        } else {
            // Tem subgrupos (além do pai). O índice 0 no $def_subgroups é o pai.
            // Se a pessoa preencheu subgrupos, o metadata os salvou a partir do índice 1.
            $i = 0;
            foreach ($def_subgroups as $idx => $sg) {
                if ($idx === 0) {
                    continue;
                } // Pula o grupo pai que só foi salvo no metadata, mas não no form

                $sgName = htmlspecialchars($sg['name']);
                $sgTechs = htmlspecialchars($sg['techs'] ?? '', ENT_QUOTES);

                echo "<div class='subgroup-block' style='border: 1px solid #ccc; padding: 10px; margin: 10px; '>";
                echo "  <div style='display:flex; justify-content:space-between; margin-bottom:10px;'>";
                echo "      <strong>Subgrupo <span class='sg-index'>".($i + 1)."</span></strong>";
                echo "      <button type='button' class='btn btn-sm btn-danger btn-remove-subgroup' style='color: white !important;' style='".($i == 0 ? 'display:none;' : '')."'><i class='fas fa-trash' style='margin-right: 5px;'></i> Remover</button>";
                echo "  </div>";
                echo "  <div style='margin-bottom: 10px;'>";
                echo "      <label>Nome do Subgrupo</label>";
                echo "      <input type='text' name='subgroups[{$i}][name]' class='form-control sg-name-input' style='width: 100%;' value='{$sgName}' placeholder='Ex: Suporte Nível 1 (Deixe em branco para alocar no Grupo Pai)'>";
                echo "  </div>";
                echo "  <div style='margin-bottom: 10px;'>";
                echo "      <label>Grupo Pai</label>";
                echo "      <div class='parent-wrapper'>";
                echo "          <select name='subgroups[{$i}][parent]' class='form-select sg-parent-select' style='width: 100%;'>";
                echo "              <option value='-1' " . (($sg['parent'] ?? '-1') == '-1' ? 'selected' : '') . ">(SIGLA)</option>";
                for ($prevFormIdx = 0; $prevFormIdx < $i; $prevFormIdx++) {
                    $prevName = htmlspecialchars($def_subgroups[$prevFormIdx + 1]['name'] ?? '');
                    if (!empty($prevName)) {
                        $selected = (($sg['parent'] ?? '') == (string)$prevFormIdx) ? 'selected' : '';
                        echo "              <option value='{$prevFormIdx}' {$selected}>{$prevName}</option>";
                    }
                }
                echo "          </select>";
                echo "      </div>";
                echo "  </div>";
                echo "  <div>";
                echo "      <label>E-mails dos Técnicos Atendentes</label>";
                echo "      <input type='hidden' name='subgroups[{$i}][techs]' class='email-values' value='{$sgTechs}'>";
                echo "      <select multiple class='form-control email-autocomplete' data-placeholder='Busque e selecione técnicos cadastrados no GLPI'></select>";
                echo "      <small class='text-muted' style='display: block; margin-top: 2px;'>Na edição, carregamos os e-mails salvos na base da entidade. Se quiser sincronizar, modifique e salve.</small>";
                echo self::renderTransferSwitch('subgroups[' . $i . '][transfer]', 'Permitir que os membros deste subgrupo visualizem chamados transferidos', in_array((int)($sg['id'] ?? 0), $transferSelectedGroups, true), 'group-transfer-switch');
                echo "  </div>";
                echo "</div>";
                $i++;
            }
        }

        echo "</div>"; // Fim subgroups-container

        echo "<div style='margin: 10px;'>";
        echo "  <button type='button' id='btn-add-subgroup' class='btn btn-sm btn-primary'><i class='fas fa-plus' style='margin-right: 5px;'></i> Adicionar outro Subgrupo</button>";
        echo "</div>";

        echo "</td>";
        echo "</tr>";

        echo "</table>";

        echo "<hr style='width: 750px; border-top: 3px solid; opacity: 0.2; margin: 20px auto 10px auto;'>";

        // ── Bloco 4: Catálogo de Serviços ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr><th colspan='2'><i class='fas fa-clipboard-list' style='margin-right: 5px;'></i> Categorias do Catálogo de Serviços (Categorias ITIL)</th></tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td style='width: 35%;'>Categorias<span style='color:red;'>*</span></td>";
        echo "<td>";
        echo "<textarea name='category_names' class='form-control' style='width: 100%; height: 160px; overflow-y: scroll;' placeholder='Uma categoria por linha. Use hífen (-) para subcategorias.&#10;Ex:&#10;Hardware&#10;- Manutenção de Hardware&#10;-- Troca de Peças&#10;Software&#10;- Instalação de Software' required>" . htmlspecialchars($def_category_names) . "</textarea>";
        echo "<br><small class='text-muted'>Cada categoria será vinculada exclusivamente à nova entidade, habilitada para Incidentes e Requisições.";
        echo "<br><strong>Hierarquia:</strong> O sistema só identificará a relação pai/filho se você usar o hífen (-) no início da linha.<br>";
        echo "<span style='display:inline-block; margin-top:5px; padding:5px 10px; background:#f5f5f5; border-radius:3px; font-family:monospace; color:#333;'>";
        echo "1 (pai)<br>";
        echo "- 1.1 (filho)<br>";
        echo "- 1.2 (filho)<br>";
        echo "-- 1.2.1 (neto)<br>";
        echo "2 (pai)<br>";
        echo "- 2.1 (filho)";
        echo "</span></small>";
        echo "</td>";
        echo "</tr>";

        echo "</table>";



        echo "<hr style='width: 750px; border-top: 3px solid; opacity: 0.2; margin: 20px auto 10px auto;'>";

        // ── Botão Submeter ──
        echo "<table class='tab_cadre_fixe' style='width: 750px;'>";
        echo "<tr class='tab_bg_2'>";
        echo "<td class='center' style='padding: 15px;'>";
        $btnTitle = $isEdit ? 'Salvar Modificações' : 'Criar Estrutura da Entidade';

        echo "<button type='submit' id='btn-submit-wizard' class='btn btn-primary' style='font-size: 1.05em; padding: 8px 30px;'>";
        echo $btnTitle;
        echo "</button>";
        echo "</td>";
        echo "</tr>";
        echo "</table>";

        Html::closeForm();

        $wizardDraftJson = json_encode($wizardDraft, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        echo "<script>
                $(function() {
                    const wizardDraft = {$wizardDraftJson};
                    if (wizardDraft) {
                        const form = $('#form_wizard');
                        ['admin', 'support'].forEach(function(type) {
                            if (!Object.prototype.hasOwnProperty.call(wizardDraft, 'copy_profile_' + type)) {
                                form.find('[name=copy_profile_' + type + ']').closest('.profile-block').remove();
                            }
                        });

                        const container = $('#profiles-container');
                        const existingProfiles = container.find('.profile-block:not(.template)').detach();
                        (wizardDraft.name_profile_custom || []).forEach(function(name, index) {
                            let block = existingProfiles.filter(function() {
                                return $(this).find('.profile-input').val() === name;
                            }).first();
                            if (!block.length) {
                                block = container.find('.template').clone().removeClass('template').show();
                            }
                            block.find('.select2-container').remove();
                            block.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden').show();
                            block.find('.profile-input').attr('name', 'name_profile_custom[]');
                            block.find('.profile-source').attr('name', 'copy_profile_custom[]');
                            block.find('.profile-users-input').attr('name', 'users_profile_custom[]');
                            block.find('.profile-default-switch').attr('name', 'default_profile[]').val('custom:' + index).prop('disabled', false);
                            block.find('.profile-transfer-switch').val('custom:' + index).prop('disabled', false);
                            container.append(block);
                        });

                        const groupContainer = $('#subgroups-container');
                        const groupTemplate = groupContainer.find('.subgroup-block').first().clone();
                        groupContainer.empty();
                        Object.values(wizardDraft.subgroups || []).forEach(function(group, index) {
                            const block = groupTemplate.clone();
                            block.find('.select2-container').remove();
                            block.find('.email-autocomplete').empty().removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden').show();
                            block.find('.sg-index').text(index + 1);
                            block.find('.sg-name-input').attr('name', 'subgroups[' + index + '][name]').val(group.name || '');
                            block.find('.email-values').attr('name', 'subgroups[' + index + '][techs]').val(group.techs || '');
                            const parent = $('<select>', { name: 'subgroups[' + index + '][parent]', class: 'form-select sg-parent-select' });
                            parent.append(new Option('(SIGLA)', '-1'));
                            Object.values(wizardDraft.subgroups || []).slice(0, index).forEach(function(previous, parentIndex) {
                                parent.append(new Option(previous.name, String(parentIndex)));
                            });
                            parent.val(String(group.parent == null ? '-1' : group.parent));
                            block.find('.parent-wrapper').empty().append(parent);
                            block.find('.group-transfer-switch').attr('name', 'subgroups[' + index + '][transfer]').prop('checked', String(group.transfer || 0) === '1');
                            groupContainer.append(block);
                        });

                        const listIndexes = {};
                        form.find(':input[name]').each(function() {
                            const input = $(this);
                            if (input.closest('.template').length) return;
                            const name = input.attr('name');
                            if (name === 'parent_entity') return;
                            if (input.hasClass('group-transfer-switch')) return;
                            if (name === 'transfer_entity') { input.prop('checked', String(wizardDraft.transfer_entity || 0) === '1'); return; }
                            if (name === 'transfer_profiles[]') { input.prop('checked', (wizardDraft.transfer_profiles || []).indexOf(input.val()) !== -1); return; }
                            if (name === 'profiles_default[0]' || name === 'profiles_default[1]') {
                                input.val((wizardDraft.profiles_default || {})[name === 'profiles_default[0]' ? 0 : 1] || '');
                            } else if (name === 'default_profile[]') {
                                input.prop('checked', (wizardDraft.default_profile || []).indexOf(input.val()) !== -1);
                            } else if (name.endsWith('[]') && name !== 'removed_profile_ids[]') {
                                const key = name.slice(0, -2);
                                const index = listIndexes[key] || 0;
                                input.val((wizardDraft[key] || [])[index] || '').trigger('change.select2');
                                listIndexes[key] = index + 1;
                            } else if (Object.prototype.hasOwnProperty.call(wizardDraft, name)) {
                                input.val(wizardDraft[name]).trigger('change.select2');
                            }
                        });
                        (wizardDraft.removed_profile_ids || []).forEach(function(id) {
                            $('<input>', { type: 'hidden', name: 'removed_profile_ids[]', value: id }).appendTo('#removed-profiles');
                        });
                    }

                    function validateEmailsStr(str) {
                        let cleanStr = str.trim();
                        if (cleanStr === '') return false;
                        let emails = cleanStr.split(/[\\n,;]+/);
                        let emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        for (let i = 0; i < emails.length; i++) {
                            let e = emails[i].trim();
                            if (e !== '' && !emailRegex.test(e)) {
                                return false;
                            }
                        }
                        return true;
                    }

                    const emailSearchUrl = $('#form_wizard').data('email-search-url');
                    const csrfToken = $('#form_wizard input[name=_glpi_csrf_token]').val();
                    let pendingEmailRequests = 0;

                    function validateStandardProfiles() {
                        let valid = true;
                        $('#perfis-padrao-section .profile-source').each(function() {
                            if ($(this).val() === '0' || $(this).val() === null || $(this).val() === '') {
                                valid = false;
                            }
                        });
                        $('#perfis-padrao-section .email-values').each(function() {
                            if (!validateEmailsStr($(this).val())) {
                                valid = false;
                            }
                        });
                        return valid;
                    }

                    function splitEmailList(value) {
                        return String(value || '').split(/[\s,;]+/).map(function(email) {
                            return email.trim();
                        }).filter(Boolean);
                    }

                    function resolveEmails(emails) {
                        return $.ajax({
                            url: emailSearchUrl,
                            type: 'POST',
                            dataType: 'json',
                            data: { action: 'resolve', emails: emails, _glpi_csrf_token: csrfToken }
                        });
                    }

                    function initEmailPicker(select) {
                        const picker = $(select);
                        if (picker.hasClass('select2-hidden-accessible')) return;

                        const values = picker.prev('.email-values');
                        picker.select2({
                            width: '100%',
                            placeholder: picker.data('placeholder'),
                            closeOnSelect: true,
                            minimumInputLength: 2,
                            ajax: {
                                url: emailSearchUrl,
                                type: 'POST',
                                dataType: 'json',
                                delay: 250,
                                data: function(params) {
                                    return {
                                        action: 'search',
                                        term: params.term || '',
                                        _glpi_csrf_token: csrfToken
                                    };
                                },
                                processResults: function(response) {
                                    return { results: response.results || [] };
                                }
                            }
                        });

                        picker.on('change', function() {
                            values.val((picker.val() || []).join('\\n'));
                        });

                        picker.on('select2:select', function() {
                            picker.next('.select2-container').find('.select2-search__field').val('');
                            picker.select2('close');
                        });

                        const initialEmails = splitEmailList(values.val());
                        values.val('');
                        if (initialEmails.length) {
                            pendingEmailRequests++;
                            resolveEmails(initialEmails).done(function(response) {
                                const accepted = response.results || [];
                                accepted.forEach(function(item) {
                                    picker.append(new Option(item.text, item.id, true, true));
                                });
                                const acceptedEmails = accepted.map(function(item) { return item.id; });
                                values.val(acceptedEmails.join('\\n'));
                                picker.val(acceptedEmails).trigger('change.select2');
                            }).always(function() {
                                pendingEmailRequests--;
                            });
                        }
                    }

                    function initEmailPickers(scope) {
                        const root = $(scope);
                        root.filter('.email-autocomplete').add(root.find('.email-autocomplete')).each(function() {
                            initEmailPicker(this);
                        });
                    }

                    initEmailPickers($('#form_wizard').find('#perfis-padrao-section, .profile-block:not(.template), .subgroup-block'));

                    $(document).on('paste', '.select2-search__field', function(event) {
                        const picker = $(this).closest('.select2-container').prev('select.email-autocomplete');
                        if (!picker.length) return;

                        const clipboardData = event.originalEvent.clipboardData || window.clipboardData;
                        if (!clipboardData) return;
                        const pastedText = clipboardData.getData('text');
                        const pastedEmails = splitEmailList(pastedText);
                        if (!pastedEmails.some(function(email) { return email.indexOf('@') !== -1; })) return;

                        event.preventDefault();
                        pendingEmailRequests++;
                        resolveEmails(pastedEmails).done(function(response) {
                            const found = response.results || [];
                            const foundByEmail = {};
                            found.forEach(function(item) {
                                foundByEmail[item.id.toLowerCase()] = item;
                            });

                            const selected = picker.val() || [];
                            pastedEmails.forEach(function(email) {
                                const item = foundByEmail[email.toLowerCase()];
                                if (item && !selected.some(function(value) { return value.toLowerCase() === item.id.toLowerCase(); })) {
                                    picker.append(new Option(item.text, item.id, true, true));
                                    selected.push(item.id);
                                }
                            });
                            picker.val(selected).trigger('change');
                            if (found.length) {
                                picker.next('.select2-container').find('.select2-search__field').val('');
                                picker.select2('close');
                            }

                            const rejected = pastedEmails.filter(function(email) {
                                return !foundByEmail[email.toLowerCase()];
                            });
                            if (rejected.length) {
                                alert('Foram ignorados endereços que não estão cadastrados no GLPI: ' + rejected.join(', '));
                            }
                        }).always(function() {
                            pendingEmailRequests--;
                        });
                    });

                    let index = $('.subgroup-block').length;

                    function getSigla() {
                        let val = $('input[name=\"sector_abbr\"]').val().trim();
                        return val !== '' ? '(' + val + ')' : '';
                    }

                    function updateAllParentCombos(removedIndex = null) {
                        const container = $('#subgroups-container');
                        let siglaText = getSigla();
                        
                        let firstInput = container.find('.subgroup-block').first().find('.parent-wrapper input[type=\"text\"]');
                        if (firstInput.length) {
                            firstInput.val(siglaText);
                        }
                        
                        let availableParents = [];
                        container.find('.subgroup-block').each(function() {
                            let nameInput = $(this).find('input.sg-name-input');
                            if (!nameInput.length) return;
                            
                            let prevName = nameInput.val().trim();
                            let match = nameInput.attr('name').match(/\d+/);
                            if (match && prevName !== '') {
                                availableParents.push({ index: match[0], name: prevName });
                            }
                        });
                        
                        container.find('.subgroup-block').each(function() {
                            let select = $(this).find('select.sg-parent-select');
                            if (select.length === 0) return;
                            
                            let currentValue = select.val();
                            if (removedIndex !== null && currentValue === removedIndex) {
                                currentValue = '-1';
                            }
                            
                            let match = $(this).find('input.sg-name-input').attr('name').match(/\d+/);
                            if (!match) return;
                            let currentBlockIndex = match[0];
                            
                            select.empty();
                            let defaultOption = $('<option>').val('-1').text(siglaText);
                            select.append(defaultOption);
                            
                            let hasCurrentValue = false;
                            if (currentValue === '-1') hasCurrentValue = true;
                            
                            for (let i = 0; i < availableParents.length; i++) {
                                let parentInfo = availableParents[i];
                                if (parentInfo.index === currentBlockIndex) break;
                                
                                let opt = $('<option>').val(parentInfo.index).text(parentInfo.name);
                                select.append(opt);
                                if (currentValue === parentInfo.index) hasCurrentValue = true;
                            }
                            
                            if (hasCurrentValue) {
                                select.val(currentValue);
                            } else {
                                select.val('-1');
                            }
                        });
                    }

                    $('#subgroups-container').on('click', '.btn-remove-subgroup', function() {
                        let block = $(this).closest('.subgroup-block');
                        let match = block.find('input.sg-name-input').attr('name').match(/\d+/);
                        let removedIndex = match ? match[0] : null;
                        block.remove();
                        glpinewentityUnsaved.mark(document.getElementById('form_wizard'));
                        updateAllParentCombos(removedIndex);
                    });

                    $('#subgroups-container').on('input', 'input.sg-name-input', function() {
                        updateAllParentCombos();
                    });

                    $('#btn-add-subgroup').on('click', function() {
                        const container = $('#subgroups-container');
                        
                        // Validação: verifica se os blocos atuais estão preenchidos
                        let allFilled = true;
                        let emailsValid = true;
                        let isSiglaEmpty = getSigla() === '';
                        
                        container.find('.subgroup-block').each(function() {
                            const nameVal = $(this).find('input.sg-name-input').val().trim();
                            const techsVal = $(this).find('.email-values').val().trim();
                            const isFirst = $(this).index() === 0;
                            
                            if (isFirst) {
                                if (isSiglaEmpty || techsVal === '') {
                                    allFilled = false;
                                } else if (!validateEmailsStr(techsVal)) {
                                    emailsValid = false;
                                }
                            } else {
                                const parentVal = $(this).find('select.sg-parent-select, input[name$=\"[parent]\"]').val();
                                if (nameVal === '' || parentVal === null || parentVal === '' || isSiglaEmpty || techsVal === '') {
                                    allFilled = false;
                                } else if (!validateEmailsStr(techsVal)) {
                                    emailsValid = false;
                                }
                            }
                        });
                        
                        if (!allFilled || !emailsValid) {
                            alert('Por favor, preencha o Nome do Subgrupo, Grupo Pai e certifique-se de que todos os e-mails dos técnicos são válidos (ex: nome@dominio.com) em todos os blocos atuais antes de adicionar um novo.');
                            return;
                        }

                        const firstBlock = container.find('.subgroup-block').first();
                        const newBlock = firstBlock.clone();
                        
                        newBlock.find('input.sg-name-input').val('');
                        newBlock.find('.email-values').val('');
                        newBlock.find('.select2-container').remove();
                        const oldEmailSelect = newBlock.find('.email-autocomplete');
                        const emailSelect = $('<select>', {
                            multiple: true,
                            class: 'form-control email-autocomplete',
                            'data-placeholder': oldEmailSelect.attr('data-placeholder')
                        });
                        oldEmailSelect.replaceWith(emailSelect);
                        
                        newBlock.find('input.sg-name-input').attr('name', 'subgroups[' + index + '][name]');
                        newBlock.find('.email-values').attr('name', 'subgroups[' + index + '][techs]');
                        newBlock.find('.group-transfer-switch').attr('name', 'subgroups[' + index + '][transfer]').prop('checked', true);
                        newBlock.find('.sg-index').text(index + 1);
                        
                        let parentWrapper = newBlock.find('.parent-wrapper');
                        parentWrapper.empty();
                        let selectHtml = '<select name=\"subgroups[' + index + '][parent]\" class=\"form-select sg-parent-select\" style=\"width: 100%;\"></select>';
                        parentWrapper.append(selectHtml);
                        
                        const btnRemove = newBlock.find('.btn-remove-subgroup');
                        btnRemove.show();
                        // Evento de remoção agora é delegado globalmente
                        
                        container.append(newBlock);
                        glpinewentityUnsaved.mark(document.getElementById('form_wizard'));
                        initEmailPicker(emailSelect);
                        index++;
                        updateAllParentCombos();
                    });

                    // ── Lógica para Perfis Padrão ──
                    $('input[name=\'sector_abbr\']').on('input', function() {
                        let abbr = $(this).val().trim();
                        if (abbr === '') {
                            $('#profile_admin').val('');
                            $('#profile_support').val('');
                        } else {
                            $('#profile_admin').val(abbr + ' - Admin');
                            $('#profile_support').val(abbr + ' - Atendimento');
                        }
                        updateAllParentCombos();
                    });
                    // Inicializa ao carregar (se houver valor padrão)
                    $('input[name=\'sector_abbr\']').triggerHandler('input');

                    // Inicializa o select2 explicitamente com 100% de largura
                    $('.profile-select2').select2({ width: '100%' });

                    // ── Lógica para Adicionar Perfis Customizados ──
                    function syncCustomProfileDefaults() {
                        $('#profiles-container .profile-block:not(.template)').each(function(index) {
                            $(this).find('.profile-default-switch').val('custom:' + index);
                            $(this).find('.profile-transfer-switch').val('custom:' + index);
                        });
                    }

                    $('#perfis-padrao-section, #profiles-container').on('click', '.btn-remove-profile', function() {
                        const block = $(this).closest('.profile-block');
                        const profileId = block.attr('data-existing-profile-id');
                        if (profileId) {
                            $('<input>', {
                                type: 'hidden',
                                name: 'removed_profile_ids[]',
                                value: profileId
                            }).attr('data-profile-name', block.attr('data-existing-profile-name')).appendTo('#removed-profiles');
                        }
                        block.remove();
                        glpinewentityUnsaved.mark(document.getElementById('form_wizard'));
                        syncCustomProfileDefaults();
                    });

                    $('#btn-add-profile').on('click', function() {
                        if (pendingEmailRequests > 0) {
                            alert('Aguarde a validação dos e-mails cadastrados no GLPI antes de adicionar um novo perfil.');
                            return;
                        }
                        if (!validateStandardProfiles()) {
                            alert('Por favor, selecione de qual perfil copiar e certifique-se de que todos os e-mails informados são válidos (ex: nome@dominio.com) para todos os Perfis Padrão antes de adicionar um novo.');
                            return;
                        }

                        const container = $('#profiles-container');
                        const template = container.find('.profile-block.template');
                        
                        // Valida os visíveis atuais
                        let allFilled = true;
                        let emailsValid = true;
                        container.find('.profile-block:visible').each(function() {
                            const nameVal = $(this).find('.profile-input').val().trim();
                            const copyVal = $(this).find('.profile-source').val();
                            const usersVal = $(this).find('.profile-users-input').val().trim();
                            if (nameVal === '' || copyVal === '' || copyVal === null || copyVal === '0' || usersVal === '') {
                                allFilled = false;
                            } else if (!validateEmailsStr(usersVal)) {
                                emailsValid = false;
                            }
                        });
                        
                        if (!allFilled || !emailsValid) {
                            alert('Por favor, preencha o nome do perfil, selecione de qual perfil copiar e certifique-se de que todos os e-mails informados são válidos (ex: nome@dominio.com) antes de adicionar um novo.');
                            return;
                        }
                        
                        const newBlock = template.clone();
                        newBlock.removeClass('template');
                        newBlock.css('display', 'block');
                        newBlock.find('.profile-input').attr('name', 'name_profile_custom[]');
                        newBlock.find('.profile-users-input').attr('name', 'users_profile_custom[]');
                        newBlock.find('.profile-default-switch').attr('name', 'default_profile[]').prop('checked', false);
                        newBlock.find('.profile-transfer-switch').prop('disabled', false).prop('checked', true);
                        
                        // Limpa o textarea de usuários
                        newBlock.find('.profile-users-input').val('');
                        
                        // Remove o lixo do select2 clonado
                        newBlock.find('.select2-container').remove();
                        
                        // Restaura o select original para inicializar o select2 novamente
                        let selectEl = newBlock.find('select.profile-select2');
                        selectEl.attr('name', 'copy_profile_custom[]');
                        selectEl.removeClass('select2-hidden-accessible')
                                .removeAttr('data-select2-id')
                                .removeAttr('tabindex')
                                .removeAttr('aria-hidden')
                                .show();
                        const emailSelect = newBlock.find('.email-autocomplete');
                        emailSelect.removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden').empty().show();
                        
                        // Gera um ID novo e limpa o valor selecionado
                        let newId = 'dropdown_copy_profile_' + Date.now();
                        selectEl.attr('id', newId).val('0');
                        selectEl.find('option').removeAttr('data-select2-id');

                        container.append(newBlock);
                        glpinewentityUnsaved.mark(document.getElementById('form_wizard'));
                        syncCustomProfileDefaults();
                        initEmailPicker(emailSelect);

                        // Inicializa select2 no novo dropdown com largura total
                        $('#' + newId).select2({ width: '100%' });
                    });

                    // Validação no Submit do Formulário
                    $('#form_wizard').on('submit', function(e) {
                        syncCustomProfileDefaults();
                        if (!$('#perfis-padrao-section .standard-profile-block, #profiles-container .profile-block:not(.template)').length) {
                            e.preventDefault();
                            alert('Mantenha pelo menos um perfil padrão ou adicional.');
                            return false;
                        }
                        if (pendingEmailRequests > 0) {
                            e.preventDefault();
                            alert('Aguarde a validação dos e-mails cadastrados no GLPI antes de enviar o formulário.');
                            return false;
                        }

                        if (!validateStandardProfiles()) {
                            e.preventDefault();
                            alert('Por favor, selecione de qual perfil copiar e certifique-se de que todos os e-mails informados são válidos (ex: nome@dominio.com) para todos os Perfis Padrão.');
                            return false;
                        }

                        let customFilled = true;
                        let customEmailsValid = true;
                        $('#profiles-container .profile-block:visible').each(function() {
                            const nameVal = $(this).find('.profile-input').val().trim();
                            const copyVal = $(this).find('.profile-source').val();
                            const usersVal = $(this).find('.profile-users-input').val().trim();
                            
                            if (nameVal === '' || copyVal === '' || copyVal === null || copyVal === '0' || usersVal === '') {
                                customFilled = false;
                            } else if (!validateEmailsStr(usersVal)) {
                                customEmailsValid = false;
                            }
                        });
                        
                        if (!customFilled || !customEmailsValid) {
                            e.preventDefault();
                            alert('Por favor, preencha o nome do perfil, selecione de qual perfil copiar e certifique-se de que todos os e-mails informados são válidos (ex: nome@dominio.com) para todos os Perfis Adicionais.');
                            return false;
                        }
                        
                        let subgroupsFilled = true;
                        let subgroupsEmailsValid = true;
                        let isSiglaEmpty = getSigla() === '';
                        
                        $('#subgroups-container .subgroup-block').each(function() {
                            const nameVal = $(this).find('input.sg-name-input').val().trim();
                            const techsVal = $(this).find('.email-values').val().trim();
                            const isFirst = $(this).index() === 0;
                            
                            if (isFirst) {
                                if (isSiglaEmpty || techsVal === '') {
                                    subgroupsFilled = false;
                                } else if (!validateEmailsStr(techsVal)) {
                                    subgroupsEmailsValid = false;
                                }
                            } else {
                                const parentVal = $(this).find('select.sg-parent-select, input[name$=\"[parent]\"]').val();
                                if (nameVal === '' || parentVal === null || parentVal === '' || isSiglaEmpty || techsVal === '') {
                                    subgroupsFilled = false;
                                } else if (!validateEmailsStr(techsVal)) {
                                    subgroupsEmailsValid = false;
                                }
                            }
                        });
                        
                        let blocks = $('#subgroups-container .subgroup-block');
                        if (blocks.length > 1) {
                            let emptyNameBlocks = [];
                            blocks.each(function(i) {
                                if ($(this).find('input.sg-name-input').val().trim() === '') {
                                    emptyNameBlocks.push(i + 1);
                                }
                            });
                            if (emptyNameBlocks.length > 0) {
                                e.preventDefault();
                                alert('O nome do subgrupo não pode ficar em branco quando há mais de um bloco. Preencha o nome no(s) Bloco(s): ' + emptyNameBlocks.join(', ') + ', ou remova o(s) bloco(s) desnecessário(s).');
                                return false;
                            }
                        }

                        if (!subgroupsFilled || !subgroupsEmailsValid) {
                            e.preventDefault();
                            alert('Por favor, preencha o Nome do Subgrupo, Grupo Pai e certifique-se de que todos os e-mails dos técnicos são válidos (ex: nome@dominio.com) em todos os Grupos/Subgrupos.');
                            return false;
                        }
                        
                        // Validação de edição de categorias
                        let isEdit = " . ($isEdit ? 'true' : 'false') . ";
                        if (isEdit) {
                            let catTextarea = document.querySelector('textarea[name=\"category_names\"]');
                            if (catTextarea && catTextarea.value !== catTextarea.defaultValue) {
                                if (!confirm('Atenção: Você alterou as categorias ITIL. Ao salvar, as categorias iguais serão mantidas, as novas serão criadas e as removidas do texto serão excluídas (categorias ITIL não suportam inativação). Categorias em uso por chamados não serão excluídas e você será avisado.\\n\\nDeseja prosseguir?')) {
                                    e.preventDefault();
                                    return false;
                                }
                            }
                        }                        
                        const removedProfiles = $('#removed-profiles input').map(function() {
                            return $(this).attr('data-profile-name');
                        }).get();
                        if (removedProfiles.length && !confirm('Atenção: ao salvar, os perfis abaixo serão excluídos do GLPI, incluindo seus vínculos com usuários em todas as entidades:\\n\\n' + removedProfiles.join('\\n') + '\\n\\nDeseja continuar?')) {
                            e.preventDefault();
                            return false;
                        }
                        if (!glpinewentityUnsaved.confirmOtherChanges(this)) {
                            e.preventDefault();
                            return false;
                        }
                        // Se chegou até aqui, todas as validações passaram.
                        // Troca o texto do botão para Salvando...
                        $('#btn-submit-wizard').html('<i class=\"fas fa-spinner fa-spin\" style=\"margin-right: 5px;\"></i> Salvando...').css('pointer-events', 'none').css('opacity', '0.7');
                    });

                });
            </script>";

        echo "</div>";

        return true;
    }

}
