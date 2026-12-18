<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Dynamic_menu.php
 */
class Dynamic_menu {

    private $ci;                // for CodeIgniter Super Global Reference.

    private $id_menu        = 'id="menu"';
    private $class_menu     = 'class="menu"';
    private $class_parent   = 'class="parent"';
    private $class_last     = 'class="last"';

    function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->database();
        $this->ci->load->helper(array('url', 'html'));
        $this->ci->load->library('session');
    }

    /**
     * build_menu($table, $type, $otori)
     *
     * Builds the dynamic dropdown menu based on user access in `otori`.
     */
    function build_menu($table = '', $type = '0', $otori = '0')
    {
        $CI =& get_instance();
        $user_id = $CI->session->userdata('pcUser');

        if (empty($user_id)) {
            return '';
        }

        $sql = "
            SELECT
                a.id,
                a.title,
                a.link_type,
                a.page_id,
                a.module_name,
                a.url,
                a.uri,
                a.dyn_group_id,
                a.position,
                a.target,
                a.parent_id,
                a.is_parent,
                b.akses AS show_menu
            FROM dyn_menu a
            INNER JOIN otori b ON a.id = b.menu_id
            WHERE b.user_id = ?
            ORDER BY a.position, a.id
        ";

        $query = $CI->db->query($sql, array($user_id));

        if (!$query || $query->num_rows() == 0) {
            return '';
        }

        $menu = array();

        foreach ($query->result() as $row) {
            $menu[$row->id] = array(
                'id'        => $row->id,
                'title'     => $row->title,
                'link'      => $row->link_type,
                'page'      => $row->page_id,
                'module'    => $row->module_name,
                'url'       => $row->url,
                'uri'       => $row->uri,
                'dyn_group' => $row->dyn_group_id,
                'position'  => $row->position,
                'target'    => $row->target,
                'parent'    => $row->parent_id,
                'is_parent' => $row->is_parent,
                'show'      => $row->show_menu,
            );
        }

        $query->free_result();

        $html_out = "\t" . '<div ' . $this->id_menu . '>' . "\n";
        $html_out .= "\t\t" . '<ul ' . $this->class_menu . '>' . "\n";

        foreach ($menu as $id => $item) {
            if (!$this->is_top_level($item['parent']) || !$this->is_visible($item)) {
                continue;
            }

            $html_out .= $this->render_item($menu, $id, array());
        }

        $html_out .= "\t\t" . '</ul>' . "\n";
        $html_out .= "\t" . '</div>' . "\n";

        return $html_out;
    }

    private function is_top_level($parent)
    {
        if ($parent === null) {
            return true;
        }

        $trimmed = trim((string) $parent);
        return ($trimmed === '' || $trimmed === '0');
    }

    private function is_visible($item)
    {
        $value = strtolower(trim((string) $item['show']));
        return in_array($value, array('1', 'true', 'yes', 'y'), true);
    }

    private function render_item($menu, $id, $visited)
    {
        if (!isset($menu[$id]) || isset($visited[$id])) {
            return '';
        }

        $visited[$id] = true;
        $item = $menu[$id];

        if (!$this->is_visible($item)) {
            return '';
        }

        $children = '';
        foreach ($menu as $child_id => $child) {
            if (trim((string) $child['parent']) === trim((string) $id)) {
                $children .= $this->render_item($menu, $child_id, $visited);
            }
        }

        $has_children = ($children !== '');
        $attributes = array();

        if ($has_children || $item['is_parent']) {
            $attributes['class'] = 'parent';
        }

        if (!empty($item['target'])) {
            $allowed_targets = array('_self', '_blank', '_parent', '_top');
            if (in_array($item['target'], $allowed_targets, true)) {
                $attributes['target'] = $item['target'];
                if ($item['target'] === '_blank') {
                    $attributes['rel'] = 'noopener noreferrer';
                }
            }
        }

        $url = trim((string) $item['url']);
        if ($url === '') {
            $url = '#';
        }

        $title = htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8');

        $html = "\t\t\t" . '<li>' . anchor($url, '<span>' . $title . '</span>', $attributes);

        if ($has_children) {
            $html .= "\n\t\t\t\t" . '<div>' . "\n";
            $html .= "\t\t\t\t\t" . '<ul>' . "\n";
            $html .= $children;
            $html .= "\t\t\t\t\t" . '</ul>' . "\n";
            $html .= "\t\t\t\t" . '</div>' . "\n\t\t\t";
        }

        $html .= '</li>' . "\n";

        return $html;
    }

    /**
     * get_childs($menu, $parent_id, $tampung)
     *
     * Kept for backwards compatibility.
     */
    function get_childs($menu, $parent_id, $tampung = array())
    {
        $html = '';

        foreach ($menu as $id => $item) {
            if (trim((string) $item['parent']) === trim((string) $parent_id)) {
                $html .= $this->render_item($menu, $id, array());
            }
        }

        return ($html !== '') ? $html : FALSE;
    }
}

/* End of file Dynamic_menu.php */
/* Location: ../application/libraries/Dynamic_menu.php */
