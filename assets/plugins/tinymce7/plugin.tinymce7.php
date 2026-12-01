<?php
/**
 * TinyMCE 7 Configuration with Monaco Editor Plugin
 * version 1.03
 */

if(!defined('MODX_BASE_PATH')){die('What are you doing? Get out of here!');}

switch (evo()->event->name) {

    case 'OnRichTextEditorRegister':
        evo()->event->output('TinyMCE7'); // Имя редактора
        break;

    case 'OnRichTextEditorInit':
        if ($editor == 'TinyMCE7') {

            $others_params = "";
            if(!empty($params['others_params'])) $others_params = $params['others_params'].",";

            // Определение языка интерфейса
            if(evo()->getConfig('manager_language')=="ru" ||
                evo()->getConfig('manager_language')=="russian-UTF8" ||
                evo()->getConfig('manager_language')=="russian") {
                $lang = "ru";
            }
            else $lang = evo()->getConfig('manager_language');

            $initvs = [];
            foreach(evo()->event->params['elements'] as $id) {
                $initvs[] = "#".$id;
            }
            $initvs = implode(',', $initvs);

            $which_browser = evo()->getConfig('which_browser');

            $output = '

<script src="/assets/plugins/tinymce7/tinymce.min.js"></script>
<script>
    // ============================================================
    // FILE PICKER ДЛЯ TINYMCE 7 — УНИВЕРСАЛЬНЫЙ
    // ============================================================

    let tinymceFilePickerCallback = null;
    let tinymceFilePickerFieldId = null;
    let tinymceFilePickerWin = null;
    let tinymceFilePickerCleanup = null;

    // ---- Нормализация URL: гарантируем ведущий "/" ----
    function tinymceNormalizeUrl(url) {
        if (typeof url !== "string") return url;
        url = url.trim();
        if (url === "") return url;

        // Абсолютные URL с протоколом не трогаем
        if (/^(https?:)?\/\//i.test(url)) return url;
        // data:, blob:, mailto: и т.п. не трогаем
        if (/^[a-z][a-z0-9+.-]*:/i.test(url)) return url;

        // Убираем ведущие ./ и ../
        url = url.replace(/^(\.\.?\/)+/, "");

        // Добавляем ведущий слэш, если его нет
        if (url.charAt(0) !== "/") {
            url = "/" + url;
        }
        return url;
    }

    function tinymceApplyFilePickerUrl(url) {
        if (typeof tinymceFilePickerCallback !== "function") return false;
        const cb = tinymceFilePickerCallback;
        tinymceFilePickerCallback = null;
        tinymceFilePickerFieldId = null;
        if (typeof tinymceFilePickerCleanup === "function") {
            try { tinymceFilePickerCleanup(); } catch(e) {}
            tinymceFilePickerCleanup = null;
        }
        cb(tinymceNormalizeUrl(url));   // нормализация здесь
        return true;
    }

    // ---- Мост для responsive_filemanager_callback (оборачиваем, не заменяем) ----
    (function installRfmCallbackBridge() {
        const prev = window.responsive_filemanager_callback;
        window.responsive_filemanager_callback = function(fieldId, url) {
            if (tinymceFilePickerFieldId && fieldId === tinymceFilePickerFieldId) {
                let pickedUrl = url;
                if (!pickedUrl) {
                    const el = document.getElementById(fieldId);
                    if (el) pickedUrl = el.value;
                }
                if (pickedUrl) {
                    tinymceApplyFilePickerUrl(pickedUrl);
                    return;
                }
            }
            if (typeof prev === "function") {
                return prev.apply(this, arguments);
            }
        };
    })();

    function openFileManagerForTinyMCE(field_type, callback) {
        if (typeof tinymceFilePickerCleanup === "function") {
            try { tinymceFilePickerCleanup(); } catch(e) {}
        }

        const uniqueFieldId = "tinymce7_picker_" + Date.now() + "_" + Math.floor(Math.random() * 100000);
        tinymceFilePickerCallback = callback;
        tinymceFilePickerFieldId = uniqueFieldId;

        const hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.id = uniqueFieldId;
        hidden.name = uniqueFieldId;
        hidden.value = "";
        document.body.appendChild(hidden);

        // ---- Перехват программной записи .value ----
        let realValue = "";
        Object.defineProperty(hidden, "value", {
            configurable: true,
            get: function() { return realValue; },
            set: function(v) {
                realValue = v;
                if (v && typeof v === "string" && v.trim() !== "") {
                    setTimeout(function() {
                        tinymceApplyFilePickerUrl(v);
                    }, 0);
                }
            }
        });

        // ---- Страховка: перехват SetUrl (штатный filemanager) ----
        const originalSetUrl = window.SetUrl;
        const originalLastImageCtrl = window.lastImageCtrl;
        const originalLastFileCtrl  = window.lastFileCtrl;

        if (field_type === "images") {
            window.lastImageCtrl = uniqueFieldId;
        } else {
            window.lastFileCtrl = uniqueFieldId;
        }

        window.SetUrl = function(url) {
            if (url) {
                hidden.value = url;
            }
            window.SetUrl = originalSetUrl;
            window.lastImageCtrl = originalLastImageCtrl;
            window.lastFileCtrl  = originalLastFileCtrl;
        };

        // ---- Очистка ----
        tinymceFilePickerCleanup = function() {
            if (window.SetUrl !== originalSetUrl) {
                window.SetUrl = originalSetUrl;
            }
            window.lastImageCtrl = originalLastImageCtrl;
            window.lastFileCtrl  = originalLastFileCtrl;
            if (hidden.parentNode) hidden.parentNode.removeChild(hidden);
            if (tinymceFilePickerWin && !tinymceFilePickerWin.closed) {
                try { tinymceFilePickerWin.close(); } catch(e) {}
            }
            tinymceFilePickerWin = null;
        };

        // ---- Открываем окно ----
        const width = Math.round(window.innerWidth * 0.9);
        const height = Math.round(window.innerHeight * 0.8);
        const screenWidth = window.screen.width;
        const screenHeight = window.screen.height;
        const left = Math.round((screenWidth - width) / 2);
        const top = Math.round((screenHeight - height) / 2);

        const url = "/manager/media/browser/'
            . $which_browser .
            '/browser.php?Type=" + field_type
            + "&field_id=" + encodeURIComponent(uniqueFieldId)
            + "&popup=1&relative_url=1";

        tinymceFilePickerWin = window.open(
            url,
            "Responsive Filemanager",
            "width=" + width + ",height=" + height
            + ",resizable=yes,scrollbars=yes,left=" + left + ",top=" + top
        );

        // ---- Fallback: окно закрылось без записи ----
        const pollTimer = setInterval(function() {
            if (!tinymceFilePickerFieldId) { clearInterval(pollTimer); return; }
            if (tinymceFilePickerWin && tinymceFilePickerWin.closed) {
                clearInterval(pollTimer);
                setTimeout(function() {
                    if (tinymceFilePickerFieldId && realValue) {
                        tinymceApplyFilePickerUrl(realValue);
                    } else if (tinymceFilePickerFieldId) {
                        if (typeof tinymceFilePickerCleanup === "function") {
                            try { tinymceFilePickerCleanup(); } catch(e) {}
                            tinymceFilePickerCleanup = null;
                        }
                        tinymceFilePickerCallback = null;
                        tinymceFilePickerFieldId = null;
                    }
                }, 300);
            }
        }, 500);

        const baseCleanup = tinymceFilePickerCleanup;
        tinymceFilePickerCleanup = function() {
            clearInterval(pollTimer);
            baseCleanup();
        };
    }

    // ============================================================
    // ИНИЦИАЛИЗАЦИЯ TINYMCE
    // ============================================================
    tinymce.init({
        license_key: "gpl",
        schema: "html5",
        valid_elements: "' . $params['valid_elements'] . '",
        selector: "' . $initvs . '",
        paste_as_text: ' . $params['paste_as_text'] . ',
        height: "' . $params['height'] . '",
        width: "' . $params["width"] . '",
        //max_height: "' . $params['max_height'] . '",
        paste_data_images: ' . $params['paste_data_images'] . ',
        relative_urls: false,
        document_base_url: "/",
        plugins: "' . $params['plugins'] . '",
        //base_url: "/assets/plugins/tinymce7",
        external_plugins: {
            "customlink": "/assets/plugins/tinymce7/plugins/customlink/plugin_modified.js",
            // Плагин Monaco Editor для подсветки исходного кода
            "monacode": "/assets/plugins/tinymce7/plugins/monacode/plugin.js"
        },

        // ============================================
        // КОНФИГУРАЦИЯ ПЛАГИНА MONACO EDITOR
        // ============================================
        monaco_config: {
            theme: "VS Light",        // Тема: tinymce-dark, html-pro, vs-dark, vs, tinymce-light
            fontSize: 14,                 // Размер шрифта (12, 14, 16, 18)
            minimap: true,                // Показывать миникарту справа
            wordWrap: "on",               // Перенос строк: "on", "off"
            tabSize: 2,                   // Размер табуляции (пробелы)
            formatOnOpen: true,           // Автоформатирование при открытии
            lineHeight: 22,               // Высота строки
            lineNumbers: "on",            // Нумерация строк: "on", "off", "relative"
            scrollBeyondLastLine: false,  // Прокрутка за последнюю строку
            automaticLayout: true,        // Автоматический ресайз при изменении размера
            readOnly: false               // Режим только для чтения
        },
        // ============================================

        // Добавляем кнопку monacode в тулбар
        toolbar: "' . $params['toolbar'] . '",

        menubar: ' . $params['menubar'] . ',
        content_css: "' . $params['content_css'] . '",
        language: "' . $lang . '",
        language_url: "/assets/plugins/tinymce7/langs/' . $lang . '.js",

        quickbars_selection_toolbar: ' . $params['quickbars_selection_toolbar'] . ',
        quickbars_insert_toolbar: ' . $params['quickbars_insert_toolbar'] . ',
        ' . $others_params . '

        // ============================================
        // НАСТРОЙКИ ПЛАГИНА IMAGE
        // ============================================
        image_class_list: [
            { title: "Responsive", value: "img-responsive" },
            { title: "Rounded", value: "img-rounded" },
            { title: "Shadow", value: "img-shadow" }
        ],
        image_advtab: true,

        // ============================================
        // SETUP - ХУКИ СОБЫТИЙ
        // ============================================
        setup: function(editor) {
            editor.on("PostProcess", function (e) {
                if (e.content) {
                    e.content = e.content.replace(/<iframe(.*?)sandbox=".*?"(.*?)>/g, "<iframe$1$2>");
                }
            });

            editor.shortcuts.add("alt+shift+h", "Открыть исходный код (Monaco Editor)", function() {
                editor.execCommand("mceMonacoSource");
            });
        },

        // ============================================
        // FILE PICKER - ИНТЕГРАЦИЯ С ФАЙЛОВЫМ МЕНЕДЖЕРОМ
        // ============================================
        file_picker_types: "file image media",

        file_picker_callback: function(callback, value, meta) {
            let rfmTypeParameter;

            if (meta.filetype === "image") {
                rfmTypeParameter = "images";
            } else if (meta.filetype === "file" || meta.filetype === "media") {
                rfmTypeParameter = "files";
            } else {
                console.warn("Неизвестный тип файла в file_picker_callback: " + meta.filetype);
                return;
            }

            openFileManagerForTinyMCE(rfmTypeParameter, callback);
        },

        // ============================================
        // PASTE - ОЧИСТКА КОНТЕНТА ИЗ WORD
        // ============================================
        paste_preprocess: function(plugin, args) {
            args.content = cleanWordHtml(args.content);
          },
          paste_postprocess: function(plugin, args) {
            args.node.innerHTML = cleanWordHtml(args.node.innerHTML);
           }
        });

    // Функция для очистки HTML из Word
    function cleanWordHtml(html) {
        html = html.replace(/<!--.*?-->/g, "");              // Удаляем комментарии
        html = html.replace(/<style[^>]*>.*?<\/style>/gsi, ""); // Удаляем стили
        html = html.replace(/<meta[^>]*>/g, "");             // Удаляем мета-теги
        html = html.replace(/<o:[^>]*>/g, "");               // Удаляем Office-теги
        html = html.replace(/\s*class="[^"]*"/g, "");        // Удаляем классы
        html = html.replace(/\s*style="[^"]*"/g, "");        // Удаляем инлайновые стили
        html = html.replace(/\s*face="[^"]*"/g, "");         // Удаляем атрибуты шрифтов
        html = html.replace(/\s*(lang|align)="[^"]*"/g, ""); // Удаляем лишние атрибуты
        html = html.replace(/<p[^>]*>\s*&nbsp;\s*<\/p>/g, ""); // Удаляем пустые параграфы
        html = html.replace(/<span[^>]*>(.*?)<\/span>/g, "$1"); // Удаляем лишние span
        return html;
    }

</script>
';
            evo()->event->output($output);
        }
        break;
}