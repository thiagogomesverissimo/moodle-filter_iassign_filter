<?php

/**
 * Filter iAssign
 * 
 * Release Notes:
 * - v 1.4 2017/03/13
 *   + Now is possible to load iVProgH5 inside any Moodle text
 * - v 1.3 2016/02/17
 *   + Now this filter when used by iAssign in activity preview show the menus of iGeom
 *     Called by: '/mod/iassign/locallib.php : function preview_ilm(): $tag_filter_filtered = format_text($tag_filter, FORMAT_MOODLE, array('overflowdiv'=>true, 'allowid'=>true)); // Moodle 3.X'
 *     In 'filter($text, array $options = array())': the new variable '$show_all'
 *     In 'convert_applet($file, $width, $height, $toolbar, $file_string, $fileid, $show_all)': use '$show_all' eventually to avoid "<param name='SOH_ADD' value='ADD'>"
 *   + Now also uses the version 2.0 of iLM standard
 * 
 * - v 1.2 2014/01/10
 *   + Remove comment unread function of filter module.
 * 
 * - v 1.1 2013/10/31
 *   + Fix bugs in message alert in iassign title and remove message alert of the description by cache error.
 *
 * @author Patricia Alves Rodrigues
 * @author Leônidas O. Brandão
 * @contributor Luciano Oliveira Borges
 * @version v 1.3 2016/02/17
 * @package iassign_filter
 * @since 2010/09/27
 * @copyright iMatica (<a href="http://www.matematica.br">iMath</a>) - Computer Science Dep. of IME-USP (Brazil)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @see moodle_text_filter
 */
// Moodle core defines constant MOODLE_INTERNAL which shall be used to make sure that the script is included and not called directly.
defined('MOODLE_INTERNAL') || die();

/**
 * This class looks for email addresses in Moodle text and
 * hides them using the Moodle obfuscate_text function.
 * @see moodle_text_filter
 */
class filter_iassign_filter extends moodle_text_filter {

  /**
   * This takes the HTML to be filtered as an argument
   * @param string $text The text for filter
   * @param array $options An array for option in the filter
   * @return string Return the text with filter
   */
  function filter ($text, array $options = array()) {

    global $CFG, $DB, $USER, $COURSE;

    //D echo "filter.php: filter: options<br/>";
    //D foreach ($options as $str1 => $str2) echo " - $str1 = $str2<br/>\n";
    //TODO: Here reaches '/iassign_filter/filter.php : function 'filter($text, array $options = array())' with parameter 'originalformat=0' (in glossary is 1)
    //TODO: then, I changed '/iassign_filter/filter.php' (functions 'filter(...) and ) to avoid 'SOH_ADD' if 'originalformat=0'
    $show_all = false;
    if (!isset($options['originalformat']) || $options['originalformat'] == 0)
      $show_all = true;

    if (file_exists($CFG->dirroot . '/mod/iassign/version.php')) {

      $strs = explode("&lt;/ia&gt;", $text); // < (&lt;) - >(&gt;)
      if (count($strs) > 1) {
        $expressions = array();
        foreach ($strs as $str) {
          $tmp = explode("&lt;ia", $str); // < (&lt;) - / (&frasl;) >(&gt;)
          if (count($tmp) > 1)
            $expressions[] = trim($tmp[1]);
          }

        $text = str_replace("&lt;/ia&gt;", "<br/>", $text);
        $text = str_replace("&lt;ia", "<br/>", $text);

        foreach ($expressions as $expression) {
          // default
          $toolbar = 'disable'; // enable (habilita a barra de botões) disable (desabilita a barra de botões)
          $width = 800;
          $height = 600;

          $tmp = explode("&gt;", $expression); //  >(&gt;)
          $params = trim($tmp[0]);
          $fileid = trim($tmp[1]);

          $params = str_replace("'", "", $params);
          $params = str_replace("&quot;", "", $params);
          $params = explode(" ", $params);

          foreach ($params as $param) {
            $tmp1 = explode("=", $param);

            if ($tmp1[0] == "toolbar")
              $toolbar = $tmp1[1];

            if ($tmp1[0] == "width")
              $width = $tmp1[1];

            if ($tmp1[0] == "height")
              $height = $tmp1[1];
            } // foreach ($params as $param)

          $fs = get_file_storage();
          $file = $fs->get_file_by_id($fileid);
          $ia_content = '';
          $filename = '';
          $output = '';
          if ($file) {
            $filename = $file->get_filename();
            $ia_content = $file->get_content();
            $file_string = utf8_encode($ia_content);
            $output = $this->convert_applet($filename, $width, $height, $toolbar, $file_string, $fileid, $show_all);
          } else {
            $output = "<strong>" . get_string('filenotfound', 'filter_iassign_filter') . "</strong>";
            }

          $text = str_replace($expression, $output, $text);
          } // foreach ($expressions as $expression)
        } // if (count($strs)>1)
      //TODO Retirar quando atualizar todo os iassign que estão com a tag &lt;ia_uc&gt;
      $strs = explode("&lt;ia_uc&gt;", $text);
      if (count($strs) > 1) {
        $tmp = explode("&lt;/ia_uc&gt;", $strs[1]);
        $expression = trim($tmp[0]);
        $text = $strs[0];
        }
      } // if (file_exists($CFG->dirroot . '/mod/iassign/version.php'))

    return $text;
    } // function filter($text, array $options = array())


  /**
   * Convert paramms to html tag for applet
   * @param string $file Filename of applet
   * @param string $width Width of applet in html page
   * @param string $height Height of applet in html page
   * @param string $toolbar Enable toolbar of applet
   * @param string $file_string The content for applet load
   * @param string $fileid Id for identify of applet
   * @return string Return html tag with a string  
   */
  function convert_applet ($file, $width, $height, $toolbar, $file_string, $fileid, $show_all) {
    global $CFG, $DB, $USER;

    $tmp = explode(".", $file);
    $ilm_extension = $tmp[1];

    $iassign_ilms = $DB->get_records("iassign_ilm", array('enable' => 1, 'parent' => 0));
    foreach ($iassign_ilms as $value) {
      $ilm_extensions = explode(",", $value->extension);
      if (in_array($ilm_extension, $ilm_extensions))
        $iassign_ilm = $value;
        }

    $output = '';
    if (empty($iassign_ilm)) {
      $output = "<strong>" . $ilm_extension . ": " . get_string('extensionnotfound', 'filter_iassign_filter') . "</strong>";
    } else { // else if (empty($iassign_ilm))
      $lang = substr(current_language(), 0, 2);
      $file_class = $iassign_ilm->file_class;
      $notSEND = true;

      $file_url = array();
      $fs = get_file_storage();
      $files_jar = explode(",", $iassign_ilm->file_jar);

      foreach ($files_jar as $fj) {
        $file = $fs->get_file_by_id($fj);
        if (!$file)
          die($OUTPUT->notification(get_string('error_confirms_jar', 'iassign'), 'notifyproblem'));
        $url = moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(), $file->get_filearea(), $file->get_itemid(), $file->get_filepath(), $file->get_filename());
        array_push($file_url, $url);
        }

      $enderecoPOST = "";
      $iassignid = 0;

      $view = -1;
      $token = '';
      $end_file = $CFG->wwwroot . '/mod/iassign/ilm_security.php?id=' . $fileid . '&token=' . $token . '&view=' . $view;

      if ($ilm_extension=="html" || $ilm_extension=="ivph") { // For now if it is iVProgH5
        require_once ($CFG->dirroot . '/mod/iassign/ilm_security.php'); // function 'write_iLM_security(...)'
        $timecreated = time(); $token = md5($timecreated);
        $md_file = $fs->get_file_by_id($fileid);
        $ilm_content_file = $md_file->get_content();

        $id_iLM_security = ilm_security::write_iLM_security($USER->id, $timecreated, -1, $ilm_content_file); // insert in 'iassign_security' from ./mod/iassign/ilm_security.php
        $paramaux = 'id=' . $id_iLM_security . '&ilmid=' . $iassign_ilm->id  . '&token=' . $token . '&view=0';
        $url_file = $CFG->wwwroot . '/mod/iassign/ilm_security.php?' . $paramaux;
	//D echo $CFG->wwwroot . '/mod/iassign/ilm/' . $file_class . '?1=1&' . $paramaux . "<br/>\n";
	//D echo $url_file . "<br/>\n"; // http://localhost/moodle321p/mod/iassign/ilm_security.php?action=preview&id=388&ilmid=7&token=36cde72e2ab2b9ee15fa9dbb2dc037d9&view=0

        $paramsStr  = "iLM_PARAM_SendAnswer=false";
        $paramsStr .= "&lang=" . $lang; // get the language defined in Moodle
        $paramsStr .= "&iLM_PARAM_AssignmentURL=true";
        $paramsStr .= "&iLM_PARAM_Assignment=" . urlencode($url_file);
	//D echo "src=" . $CFG->wwwroot . '/mod/iassign/ilm/' . $file_class . '?' . $paramsStr . "<br/>\n"; // %3F = '?'

        $parameters = ' style="width: ' . $width . 'px; height: ' . $height . 'px;" ';
        $output .= "\n" . '<iframe frameborder="0" name="iLM" src="' . $CFG->wwwroot . '/mod/iassign/ilm/' . $file_class . '?' . $paramsStr . '" ' . $parameters . ' id="iLM">' . "\n";
        $output .= '</iframe>' . "\n";
        }
      else { // else if HTML5
        $output .= "
  <applet name='iLM' code='$file_class' archive='" . implode(",", $file_url) . "' width='$width' height='$height' vspace=10 hspace=10>
    <param name='lang' value='$lang'/>\n";

        if ($toolbar == "disable") // particular option of iGeom
          if (!$show_all) // if true => came here from 'locallib.php : preview_ilm()'
            $output .="         <param name='SOH_ADD' value='ADD'>";
        $output .="
    <!-- parameters on standart iLM 2 -->
    <param name='iLM_PARAM_Assignment' value='" . $end_file . "' />
    <param name='iLM_PARAM_SendAnswer' value='false' />

    <!-- parameters on standart iLM 1 -->
    <param name='MA_PARAM_PropositionURL' value='true'/>
    <param name='MA_PARAM_notSEND' value='false'/>
    <param name='MA_PARAM_addresPOST' value='$enderecoPOST' /> <!-- 2 -->
    <param name='MA_PARAM_Proposition' value='" . $end_file . "' />
  </applet> \n";
        } // else if HTML5

      } // else if (empty($iassign_ilm))

    return $output;
    } // function convert_applet($file, $width, $height, $toolbar, $file_string, $fileid, $show_all)

  }
