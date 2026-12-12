<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * German strings for the imageselect question type.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addmoreimages'] = 'Auswählbare Bilder hinzufügen';
$string['aibackend'] = 'KI-System für Bilder';
$string['aibackend_core_ai_subsystem'] = 'KI-Subsystem von Moodle';
$string['aibackend_desc'] = 'Das KI-System, das die Bilder erzeugt. Das KI-Subsystem von Moodle (ab Moodle 4.5) verwendet die KI-Anbieter unter Website-Administration > Allgemein > KI. Local AI manager (https://github.com/mebis-lp/moodle-local_ai_manager) verwendet seinen Einsatzzweck „Bildgenerierung“ mit eigenen Mandanten, Kontingenten und Limits. tool_aiconnect wird nicht angeboten, da es keine Bilder erzeugen kann.';
$string['aibackend_local_ai_manager'] = 'Local AI manager';
$string['aibackendnotinstalled'] = '{$a} (nicht installiert)';
$string['aigenerate'] = 'Erzeugen';
$string['aigenerated'] = 'Bild für {$a} erzeugt. Sie können es dort bei Bedarf bearbeiten.';
$string['aigeneratefailed'] = 'Das Bild konnte nicht erzeugt werden. Versuchen Sie es erneut oder ändern Sie die Beschreibung.';
$string['aigenerateimage'] = 'Bilder mit KI erzeugen';
$string['aigenerateimage_desc'] = 'Erlaubt Lehrenden, im Fragenformular Bilder für die Bildfelder mit den KI-Anbietern der Website zu erzeugen. Ein Anbieter, der Bilder erzeugen kann, muss aktiviert sein (Website-Administration > Allgemein > KI). Lehrende benötigen die Fähigkeit qtype/imageselect:generateimage und müssen zuerst der KI-Richtlinie zustimmen.';
$string['aigenerating'] = 'Wird erzeugt…';
$string['aiheading'] = 'KI-Bilder';
$string['aiheading_desc'] = 'Bilder mit den KI-Anbietern der Website erzeugen.';
$string['aiimage'] = 'Bild mit KI erzeugen';
$string['aiimage_help'] = 'Beschreiben Sie das gewünschte Bild und wählen Sie das Bildfeld, in das es eingefügt werden soll. Klicken Sie dann auf „Erzeugen“. Das Bild ersetzt ein vorhandenes Bild in diesem Feld und kann dort wie ein hochgeladenes Bild zugeschnitten, gedreht oder rückgängig gemacht werden. Die Bilder werden vom KI-Anbieter der Website erzeugt, prüfen Sie sie daher vor der Verwendung.';
$string['aiprompt'] = 'Bild beschreiben';
$string['aipromptplaceholder'] = 'Zum Beispiel: eine Comic-Kuh auf einem hellblauen Kreis';
$string['aipromptrequired'] = 'Beschreiben Sie zuerst das gewünschte Bild.';
$string['aislot'] = 'Einfügen in';
$string['aislotoption'] = 'Bild {$a}';
$string['aistatusadminonly'] = '(Nur für Administrator/innen sichtbar.)';
$string['confetti'] = 'Konfetti werfen';
$string['confetti_desc'] = 'Wirft Konfetti, wenn Teilnehmer/innen eine Bildauswahl-Frage richtig beantworten. Es wird einmal geworfen, direkt nachdem die Antwort geprüft wurde, und nicht, wenn das Gerät reduzierte Bewegung verlangt.';
$string['confettiheading'] = 'Konfetti';
$string['confettiheading_desc'] = 'Eine kleine Feier für richtige Antworten. Die Vorlagen stammen aus dem Plugin Confetti (local_confetti) von Odei Alba.';
$string['confettipreset'] = 'Konfetti-Vorlage';
$string['confettipreset_desc'] = 'Die Art des Konfettis. Feuerwerk und Schulfarben dauern 15 Sekunden.';
$string['confettipresetemoji'] = 'Emoji';
$string['confettipresetfireworks'] = 'Feuerwerk';
$string['confettipresetrealistic'] = 'Realistisch';
$string['confettipresetschool'] = 'Schulfarben';
$string['confettipresetsnow'] = 'Schnee';
$string['confettipresettext'] = 'Text';
$string['confettipreview'] = 'Konfetti-Vorschau';
$string['confettipreview_desc'] = 'Zeigt das Konfetti mit der oben gewählten Vorlage und dem Text, bevor Sie speichern.';
$string['confettitext'] = 'Konfetti-Text';
$string['confettitext_desc'] = 'Der Text oder das Emoji für die Vorlage „Text“, zum Beispiel ⭐ oder Super!';
$string['correctanswer'] = 'Richtige Antwort';
$string['imagealt'] = 'Bild {$a}';
$string['imageeditor_ainotavailable'] = 'Das Erzeugen von Bildern mit KI ist hier nicht verfügbar.';
$string['imageeditor_aipolicynotaccepted'] = 'Sie müssen der KI-Richtlinie zustimmen, bevor Sie Bilder erzeugen.';
$string['imageeditor_aipurposeplace'] = 'Erzeugen von Bildern für die Bildfelder im Formular der Bildauswahl-Frage.';
$string['imageeditor_aistatus_backendmissing'] = 'Das Erzeugen von Bildern mit KI wird nicht angezeigt, weil das in den Einstellungen der Bildauswahl gewählte KI-System nicht installiert ist.';
$string['imageeditor_aistatus_backendunavailable'] = 'Die Bilderzeugung ist im gewählten KI-System nicht verfügbar.';
$string['imageeditor_aistatus_courseoff'] = 'Das Erzeugen von Bildern mit KI wird nicht angezeigt, weil KI-Werkzeuge in diesem Kurs ausgeschaltet sind.';
$string['imageeditor_aistatus_nocapability'] = 'Das Erzeugen von Bildern mit KI wird nicht angezeigt, weil Sie hier nicht die nötige Fähigkeit haben.';
$string['imageeditor_aistatus_nomodel'] = 'Das Erzeugen von Bildern mit KI wird nicht angezeigt, weil bei keinem KI-Anbieter, der Bilder erzeugen kann, ein Modell eingestellt ist. Prüfen Sie die Einstellungen für die Bilderzeugung unter {$a}.';
$string['imageeditor_aistatus_noprovider'] = 'Das Erzeugen von Bildern mit KI wird nicht angezeigt, weil kein KI-Anbieter für die Bilderzeugung aktiviert ist. Richten Sie einen unter {$a} ein.';
$string['imageeditor_aspectratio'] = 'Seitenverhältnis';
$string['imageeditor_aspectratiofree'] = 'Frei';
$string['imageeditor_cropapplyhint'] = 'Zuschnitt übernehmen (Eingabetaste)';
$string['imageeditor_cropcancelhint'] = 'Zuschnitt abbrechen (Esc)';
$string['imageeditor_cropimage'] = 'Bild zuschneiden';
$string['imageeditor_cropoptions'] = 'Zuschnittoptionen';
$string['imageeditor_deleteimage'] = 'Bild löschen';
$string['imageeditor_discardchanges'] = 'Verwerfen';
$string['imageeditor_dropimage'] = 'Bild hierher ziehen oder zum Hochladen klicken';
$string['imageeditor_flipimagehorizontal'] = 'Horizontal spiegeln';
$string['imageeditor_flipimagevertical'] = 'Vertikal spiegeln';
$string['imageeditor_imagetools'] = 'Bildwerkzeuge';
$string['imageeditor_redoedit'] = 'Wiederholen';
$string['imageeditor_replaceimage'] = 'Bild ersetzen';
$string['imageeditor_resetimage'] = 'Auf Original zurücksetzen';
$string['imageeditor_resolutionlow'] = 'Für die beste Qualität empfehlen wir ein Bild mit mindestens 512 Pixel Breite.';
$string['imageeditor_rotateimageleft'] = 'Nach links drehen';
$string['imageeditor_rotateimageright'] = 'Nach rechts drehen';
$string['imageeditor_savechanges'] = 'Änderungen speichern';
$string['imageeditor_undoedit'] = 'Rückgängig';
$string['imageeditor_unsavededits'] = 'Ungespeicherte Änderungen';
$string['imageeditor_uploadimage'] = 'Bild hochladen';
$string['imagefeedback'] = 'Feedback';
$string['imagefeedback_help'] = 'Optional. Wird unter diesem Bild angezeigt, wenn Teilnehmer/innen es auswählen und die Antwort geprüft wurde. Erklären Sie bei einem richtigen Bild, warum es richtig ist, und bei einem falschen Bild, warum es falsch ist.';
$string['imagefeedbackadded'] = 'vorhanden';
$string['imagefeedbackpenalty'] = 'Feedback und Abzug';
$string['imagefeedbackright'] = 'Warum dieses Bild richtig ist';
$string['imagefeedbackwrong'] = 'Warum dieses Bild falsch ist';
$string['imagelabel'] = 'Bildbeschriftung';
$string['imagepenalty'] = 'Abzug je falschem Bild';
$string['imagepenalty_help'] = 'Wie viel für jedes falsch ausgewählte Bild abgezogen wird, als Anteil eines richtigen Bildes. Bei 100 % hebt ein falsches Bild ein richtiges auf; bei 0 % kostet ein falsches Bild nichts. Ein falsches Bild kann stattdessen einen eigenen Abzug haben, unter „Feedback und Abzug“ in seiner Zeile.';
$string['imagepenalty_setting'] = 'Standardabzug für jedes falsch ausgewählte Bild in neuen Fragen.';
$string['imagepenaltyitem'] = 'Abzug bei Auswahl';
$string['imagepenaltyitem_help'] = 'Wie viel abgezogen wird, wenn Teilnehmer/innen dieses falsche Bild auswählen, als Anteil eines richtigen Bildes. Nutzen Sie dies, wenn manche falschen Antworten schlimmer sind als andere. Lassen Sie „Wie in der Frage“ eingestellt, um den Abzug der Frage für falsche Bilder zu verwenden.';
$string['imagepenaltyquestion'] = 'Wie in der Frage';
$string['imageselect:generateimage'] = 'Bilder mit KI in Bildauswahl-Fragen erzeugen';
$string['imagestochoose'] = 'Bilder zur Auswahl';
$string['iscorrect'] = 'Ist eine richtige Antwort';
$string['markonecorrect'] = 'Mindestens ein Bild muss als richtige Antwort markiert sein';
$string['numimagestoadd'] = 'Anzahl der hinzuzufügenden Bilder';
$string['penalty'] = 'Standardabzug je falschem Bild';
$string['pluginname'] = 'Bildauswahl';
$string['pluginname_help'] = 'Teilnehmer/innen wählen aus einer Reihe von Bildern alle richtigen aus. Jedes Bild kann eine Beschriftung und ein eigenes Feedback haben.';
$string['pluginname_link'] = 'question/type/imageselect';
$string['pluginnameadding'] = 'Bildauswahl-Frage hinzufügen';
$string['pluginnameediting'] = 'Bildauswahl-Frage bearbeiten';
$string['pluginnamesummary'] = 'Teilnehmer/innen wählen aus einer Reihe von Bildern alle richtigen aus. Geeignet auch für jüngere Lernende, die noch nicht lesen können.';
$string['questionaudio'] = 'Audio zur Frage';
$string['questionaudio_help'] = 'Optional. Eine Audiodatei, zum Beispiel die vorgelesene Frage, die unter dem Fragetext abgespielt wird.

Wenn Sie keine Audiodatei haben, können Sie mit der Schaltfläche „Audio aufnehmen“ im Editor des Fragetexts eine Aufnahme machen. Diese Aufnahme gehört dann zum Fragetext, nicht zu diesem Audiofeld.';
$string['questionaudiodownload'] = 'Audio zur Frage herunterladen';
$string['questionaudiolabel'] = 'Audio zur Frage';
$string['questiontext'] = 'Fragetext';
$string['questiontext_help'] = 'Die Frage oder Anweisung über den Bildern, zum Beispiel „Welche dieser Tiere leben im Meer? Tippe alle richtigen Bilder an.“ Nennen Sie bei Bedarf, wie viele Bilder gewählt werden sollen, etwa „Wähle zwei“. Für Lernende, die noch nicht lesen können, halten Sie den Text kurz und fügen Sie Audio zur Frage hinzu, damit er angehört werden kann.';
$string['selectableitemheader'] = 'Auswählbares Bild {$a}';
$string['selected'] = 'Ausgewählt';
$string['showselectedtext'] = '„Ausgewählt“ auf gewählten Bildern anzeigen';
$string['showselectedtext_desc'] = 'Zeigt das Wort „Ausgewählt“ neben dem Kästchen auf jedem Bild, das Teilnehmer/innen gewählt haben. Das Kästchen wird in jedem Fall mit einem Punkt gefüllt; das Wort hilft Lernenden, die schon lesen können.';
$string['shuffleimages'] = 'Bilder mischen';
$string['shuffleimages_help'] = 'Wenn aktiviert, werden die Bilder bei jedem Versuch in einer anderen Reihenfolge angezeigt, damit sich Teilnehmer/innen nicht merken können, wo das richtige Bild beim letzten Mal war. Innerhalb eines Versuchs bleibt die Reihenfolge gleich.';
