<?php
/**
 * Prepare an independent FLEXIcontent 5.5 recipe catalogue for Joomla Playground.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Content;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

final class Files_RecipeLabInstallerScript
{
    private DatabaseInterface $db;

    public function install(): bool
    {
        $db = $this->db = Factory::getContainer()->get(DatabaseInterface::class);
        if (!Factory::getApplication()->isClient('cli')
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__users')->loadResult() !== 1
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__content')->loadResult() !== 0
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__flexicontent_fields')->loadResult() !== 0
            || (int) $db->setQuery('SELECT COUNT(*) FROM #__flexicontent_types')->loadResult() !== 0
            || !$db->setQuery("SELECT id FROM #__categories WHERE id=2 AND extension='com_content'")->loadResult()) {
            throw new RuntimeException('Recipe Lab needs a clean Joomla 6 installation with FLEXIcontent 5.5.');
        }

        $home = (int) $db->setQuery("SELECT id FROM #__menu WHERE client_id=0 AND home=1 AND language='*'")->loadResult();
        $actor = (int) $db->setQuery('SELECT id FROM #__users WHERE block=0')->loadResult();
        if (!$home || !$actor) {
            throw new RuntimeException('The initial menu and demo administrator must be available.');
        }

        $path = JPATH_ADMINISTRATOR . '/components/com_flexicontent';
        $this->prepareBrowserHelpers();
        $ingredient = $this->createFields($path);
        $this->setUpPermissions($path);
        $this->addRecipes($actor, $ingredient);
        $this->configure($home, $ingredient);
        return true;
    }

    private function prepareBrowserHelpers(): void
    {
        $helpers = JPATH_SITE . '/components/com_flexicontent/classes/helpers/';
        // PHP/WASM does not expose GLOB_BRACE. The upstream pattern has just
        // one extension, so a plain glob selects the same set of LESS files.
        if (!defined('GLOB_BRACE')) {
            $this->replaceOnce($helpers . 'html.php', "'*.{less}', GLOB_BRACE", "'*.less'");
        }

        // Playground uses Joomla's "mysql" driver on PDO. FLEXIcontent maps
        // "mysql" to MySQLi. Let Joomla run these selects if MySQLi is absent.
        if (!function_exists('mysqli_query')) {
            $line = '$query = $db->replacePrefix($query);';
            $fallback = <<<'PHP'
if (!function_exists('mysqli_query')) {
            $db->setQuery($query);
            $data = $assoc ? $db->loadAssocList() : $db->loadObjectList();
            return $data;
        }

PHP;
            $this->replaceOnce($helpers . 'db.php', $line, $fallback . $line);
        }
    }

    private function replaceOnce(string $path, string $find, string $replace): void
    {
        $fixed = str_replace($find, $replace, file_get_contents($path), $count);
        if ($count !== 1 || file_put_contents($path, $fixed) !== strlen($fixed)) {
            throw new RuntimeException('Unexpected FLEXIcontent 5.5 helper in ' . basename($path));
        }
    }

    private function createFields(string $path): int
    {
        $db = $this->db;
        // Use the extension's own core field definitions, with valid MariaDB dates.
        $schema = file_get_contents($path . '/installation/newinstall.sql');
        $core = trim(explode(';', $schema, 2)[0]);
        if (!str_starts_with($core, 'INSERT INTO `#__flexicontent_fields`')) {
            throw new RuntimeException('Unexpected FLEXIcontent installation schema.');
        }
        $db->setQuery(str_replace('0000-00-00 00:00:00', '1000-01-01 00:00:00', $core))->execute();
        $type = (object) [
            'id' => 1, 'name' => 'Recipe', 'alias' => 'recipe',
            'description' => 'A recipe organised by main ingredient.', 'published' => 1, 'access' => 1,
            'attribs' => json_encode(['ilayout' => 'grid', 'hide_maintext' => 0, 'allow_jview' => 1]),
        ];
        $db->insertObject('#__flexicontent_types', $type);

        // The Dashboard requires all standard item form properties on each type.
        $props = [
            'id', 'alias', 'category', 'lang', 'vstate', 'disable_comments', 'notify_subscribers',
            'notify_owner', 'captcha', 'layout_selection', 'timezone_info', 'created_by_alias',
            'publish_up', 'publish_down', 'access', 'item_screen', 'lang_assocs', 'jimages',
            'jurls', 'metadata', 'seoconf', 'display_params', 'layout_params', 'perms', 'versions',
        ];
        foreach ($props as $n => $prop) {
            $field = (object) [
                'field_type' => 'coreprops', 'name' => 'form_' . $prop,
                'label' => ucwords(str_replace('_', ' ', $prop)),
                'published' => 1, 'issearch' => 0, 'ordering' => $n + 15,
                'positions' => '', 'description' => '', 'edithelp' => 1,
                'attribs' => json_encode(['display_label' => 1, 'props_type' => $prop]),
            ];
            $db->insertObject('#__flexicontent_fields', $field);
        }
        $field = (object) [
            'field_type' => 'text', 'name' => 'ingredient', 'label' => 'Main ingredient',
            'published' => 1, 'isfilter' => 1, 'issearch' => 1, 'ordering' => 40,
            'description' => 'Filter recipes by their main ingredient.',
            'positions' => '',
            'attribs' => json_encode(['display_label' => 1, 'filter_type' => 0]),
        ];
        $db->insertObject('#__flexicontent_fields', $field, 'id');
        $db->setQuery('INSERT INTO #__flexicontent_fields_type_relations (field_id,type_id,ordering)
            SELECT id,1,ordering FROM #__flexicontent_fields')->execute();
        // Grid resolves visible fields from template positions, not the legacy column.
        $db->setQuery("UPDATE #__flexicontent_fields SET positions='' WHERE iscore=1")->execute();
        $db->setQuery("INSERT INTO #__flexicontent_templates (template,layout,position,fields) VALUES
            ('grid','items','description','text'),
            ('grid','items','top','ingredient'),
            ('grid','category','under-description-line1','ingredient')")->execute();
        return (int) $field->id;
    }

    private function setUpPermissions(string $path): void
    {
        $db = $this->db;
        $component = new Asset($db);
        if (!$component->loadByName('com_flexicontent')) {
            throw new RuntimeException('FLEXIcontent must be installed before the demo.');
        }
        // Inherit Joomla permissions for all extension actions. Do not grant guest editing.
        $rules = json_decode($component->rules ?: '{}', true);
        foreach (Access::getActionsFromFile($path . '/access.xml', "/access/section[@name='component']/") as $action) {
            $rules[$action->name] ??= [];
        }
        $component->rules = json_encode($rules, JSON_THROW_ON_ERROR);
        if (!$component->store()) {
            throw new RuntimeException($component->getError());
        }
        foreach (['field' => 'label', 'type' => 'name'] as $kind => $title) {
            $table = '#__flexicontent_' . $kind . 's';
            foreach ($db->setQuery("SELECT id, $title AS title FROM $table")->loadObjectList() as $row) {
                $asset = new Asset($db);
                $asset->name = 'com_flexicontent.' . $kind . '.' . $row->id;
                $asset->title = $row->title;
                $asset->rules = '{}';
                $asset->setLocation($component->id, 'last-child');
                if (!$asset->check() || !$asset->store()) {
                    throw new RuntimeException($asset->getError());
                }
                $db->setQuery("UPDATE $table SET asset_id=" . (int) $asset->id . ' WHERE id=' . (int) $row->id)->execute();
            }
        }
    }

    private function addRecipes(int $actor, int $ingredient): void
    {
        $db = $this->db;
        $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($actor);
        $recipes = [
            ['Lemon chickpea salad', 'Chickpeas', 'A fresh lunch with cucumber, parsley and lemon.', 'Toss one cup of cooked chickpeas with half a diced cucumber and a handful of parsley. Dress with lemon juice and olive oil.'],
            ['Smoky roasted chickpeas', 'Chickpeas', 'A crisp paprika snack for two.', 'Dry a cup of cooked chickpeas. Toss with olive oil and smoked paprika. Roast at 200 °C for 25 minutes.'],
            ['Carrot and ginger soup', 'Carrots', 'A warm bowl with ginger and a squeeze of orange.', 'Simmer four sliced carrots and a teaspoon of fresh ginger in two cups of vegetable stock for 20 minutes. Blend until smooth and add orange juice.'],
            ['Honey glazed carrots', 'Carrots', 'A sweet and savoury side dish with thyme.', 'Cut four carrots into batons. Coat with olive oil, a teaspoon of honey and a pinch of thyme. Roast at 200 °C until tender.'],
        ];
        foreach ($recipes as $index => [$title, $main, $intro, $directions]) {
            $item = new Content($db);
            $item->setCurrentUser($user);
            $values = [
                'title' => $title, 'alias' => str_replace(' ', '-', strtolower($title)),
                'introtext' => "<p>$intro</p>", 'fulltext' => "<h3>Method</h3><p>$directions</p>",
                'catid' => 2, 'state' => 1, 'access' => 1, 'language' => '*',
                'created_by' => $actor, 'version' => 1, 'ordering' => $index + 1,
                'images' => '{}', 'urls' => '{}', 'attribs' => '{}', 'metadata' => '{}',
            ];
            if (!$item->bind($values) || !$item->check() || !$item->store()) {
                throw new RuntimeException($item->getError());
            }
            $id = (int) $item->id;
            $db->setQuery("INSERT INTO #__workflow_associations (item_id,stage_id,extension) VALUES ($id,1,'com_content.article')")->execute();
            $ext = (object) [
                'item_id' => $id, 'type_id' => 1, 'is_uptodate' => 1,
                'language' => '*', 'lang_parent_id' => 0, 'sub_items' => '',
                'sub_categories' => '', 'related_items' => '', 'search_index' => "$title $main $intro $directions",
            ];
            $db->insertObject('#__flexicontent_items_ext', $ext);
            $db->setQuery("INSERT INTO #__flexicontent_cats_item_relations (catid,itemid,ordering) VALUES (2,$id,$id)")->execute();
            $relation = (object) ['field_id' => $ingredient, 'item_id' => $id, 'value' => $main];
            $db->insertObject('#__flexicontent_fields_item_relations', $relation);
        }
        $db->setQuery('INSERT INTO #__flexicontent_items_tmp
            (id,title,alias,state,catid,created,created_by,modified,modified_by,publish_up,publish_down,
             version,ordering,access,hits,featured,language,type_id,lang_parent_id)
            SELECT a.id,a.title,a.alias,a.state,a.catid,a.created,a.created_by,a.modified,a.modified_by,
             a.publish_up,a.publish_down,a.version,a.ordering,a.access,a.hits,a.featured,a.language,e.type_id,e.lang_parent_id
            FROM #__content a JOIN #__flexicontent_items_ext e ON a.id=e.item_id')->execute();
    }

    private function configure(int $home, int $ingredient): void
    {
        $db = $this->db;
        $db->setQuery("UPDATE #__categories SET title='Recipes', alias='recipes', path='recipes' WHERE id=2")->execute();
        $db->setQuery("UPDATE #__extensions SET enabled=1 WHERE type='plugin' AND
            (folder='flexicontent_fields' OR element IN ('flexisystem','flexiadvroute') OR
            (folder='osmap' AND element='com_flexicontent'))")->execute();
        $where = "type='component' AND element='com_flexicontent'";
        $config = json_decode($db->setQuery("SELECT params FROM #__extensions WHERE $where")->loadResult() ?: '{}', true);
        $params = [
            'flexi_cat_extension' => 'com_content', 'default_menu_itemid' => $home,
            // The category model reads the saved page size without a fallback.
            'limit' => 10, 'use_limit_before_search_filt' => 0, 'show_alpha' => 0,
            'lead_num' => 0, 'intro_use_image' => 0, 'intro_use_description' => 1,
            'use_versioning' => 0, 'use_search' => 1, 'use_filters' => 1,
            'filters' => (string) $ingredient, 'show_filter_labels' => 1, 'show_search_go' => 1,
            'clayout' => 'grid', 'ilayout' => 'grid', 'show_title' => 1, 'link_titles' => 1,
            'show_readmore' => 1, 'display_text' => 1,
        ];
        $db->setQuery('UPDATE #__extensions SET params=' . $db->quote(json_encode($params + $config, JSON_THROW_ON_ERROR)) . " WHERE $where")->execute();
        // FLEXIcontent's menu form requests a browser document, unavailable in CLI.
        // Keep Joomla's existing home item so its menu module and ACL stay intact.
        $component = (int) $db->setQuery("SELECT extension_id FROM #__extensions WHERE $where")->loadResult();
        $db->setQuery("UPDATE #__menu SET title='Recipes', component_id=$component,
            link='index.php?option=com_flexicontent&view=category&cid=2', params='{}' WHERE id=$home")->execute();
        // Keep the Recipes link in the header. A public catalogue needs no login box.
        $db->setQuery("UPDATE #__modules SET published=0 WHERE client_id=0 AND module='mod_login'")->execute();
        $db->setQuery("UPDATE #__modules SET position='menu', showtitle=0
            WHERE client_id=0 AND module='mod_menu' AND position='sidebar-right'")->execute();
        $style = "client_id=0 AND template='cassiopeia' AND home='1'";
        $settings = json_decode($db->setQuery("SELECT params FROM #__template_styles WHERE $style")->loadResult() ?: '{}', true);
        $settings['siteTitle'] = 'Recipe Lab';
        $settings['siteDescription'] = 'A FLEXIcontent recipe catalogue';
        $db->setQuery('UPDATE #__template_styles SET params=' . $db->quote(json_encode($settings, JSON_THROW_ON_ERROR)) . " WHERE $style")->execute();
    }
}
