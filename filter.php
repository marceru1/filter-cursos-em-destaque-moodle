<?php
defined('MOODLE_INTERNAL') || die();

class filter_cursos_destaque extends moodle_text_filter {

    public function filter($text, array $options = []) {
        if (strpos($text, '{featuredcourses}') === false) {
            return $text;
        }

        global $DB, $OUTPUT;

        // query pra buscar os cursos marcados
        $sql = "
            SELECT
                c.id,
                c.fullname,
                ctx.id AS contextid,

                (
                    SELECT f.filename
                    FROM {files} f
                    WHERE f.contextid = ctx.id
                      AND f.component = 'course'
                      AND f.filearea = 'overviewfiles'
                      AND f.mimetype LIKE 'image%'
                      AND f.filename <> '.'
                    ORDER BY f.id
                    LIMIT 1
                ) AS filename,

                (SELECT d.value FROM {customfield_data} d JOIN {customfield_field} cf ON cf.id = d.fieldid
                 WHERE d.instanceid = c.id AND cf.shortname = 'periodo') AS periodo,

                (SELECT d.value FROM {customfield_data} d JOIN {customfield_field} cf ON cf.id = d.fieldid
                 WHERE d.instanceid = c.id AND cf.shortname = 'horario') AS horario,

                (SELECT d.value FROM {customfield_data} d JOIN {customfield_field} cf ON cf.id = d.fieldid
                 WHERE d.instanceid = c.id AND cf.shortname = 'modalidade') AS modalidade,

                (SELECT d.value FROM {customfield_data} d JOIN {customfield_field} cf ON cf.id = d.fieldid
                 WHERE d.instanceid = c.id AND cf.shortname = 'local_') AS localreal,

                (SELECT d.value FROM {customfield_data} d JOIN {customfield_field} cf ON cf.id = d.fieldid
                 WHERE d.instanceid = c.id AND cf.shortname = 'publico') AS publico

            FROM {course} c
            JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = 50
            JOIN {customfield_data} dfeat ON dfeat.instanceid = c.id
            JOIN {customfield_field} ffeat ON ffeat.id = dfeat.fieldid

            WHERE ffeat.shortname = 'destaque'
              AND dfeat.intvalue = 1
              AND c.visible = 1

            ORDER BY c.sortorder
        ";

        // executa a consulta
        $records = $DB->get_records_sql($sql);

        // se nao tiver curso nao exibe nada
        if (!$records) {
            return str_replace('{featuredcourses}', '', $text);
        }

        $courses = [];

        foreach ($records as $r) {
            $imageurl = $r->filename
                ? moodle_url::make_pluginfile_url(
                    $r->contextid,
                    'course',
                    'overviewfiles',
                    null,
                    '/',
                    $r->filename
                )->out(false)
                : null;

            // envia pro template
            $courses[] = [
                'fullname'   => $r->fullname,
                'periodo'    => $r->periodo,
                'horario'    => $r->horario,
                'modalidade' => $r->modalidade,
                'localreal'  => $r->localreal,
                'publico'    => $r->publico,
                'image'      => $imageurl,
                'url'        => (new moodle_url('/course/view.php', ['id' => $r->id]))->out()
            ];
        }

        $html = $OUTPUT->render_from_template(
            'filter_cursos_destaque/featuredcourses',
            ['courses' => $courses]
        );

        return str_replace('{featuredcourses}', $html, $text);
    }
}
