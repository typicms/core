import { browserSupportsWebAuthn, startAuthentication, startRegistration } from '@simplewebauthn/browser';
import { DnDProvider } from '@vue-dnd-kit/core';
import 'bootstrap/js/dist/alert.js';
import 'bootstrap/js/dist/collapse.js';
import 'bootstrap/js/dist/dialog.js';
import 'bootstrap/js/dist/drawer.js';
import 'bootstrap/js/dist/menu.js';
import 'bootstrap/js/dist/otp-input.js';
import 'bootstrap/js/dist/tab.js';
import 'bootstrap/js/dist/tooltip.js';
import mitt from 'mitt';
import TomSelect from 'tom-select';
import { createApp } from 'vue';
import { createI18n } from 'vue-i18n';

import en from '../../lang/en.json';
import es from '../../lang/es.json';
import fr from '../../lang/fr.json';
import coreEn from '../../vendor/typicms/core/lang/en.json';
import coreEs from '../../vendor/typicms/core/lang/es.json';
import coreFr from '../../vendor/typicms/core/lang/fr.json';

import enableCheckboxesPermissions from './admin/enable-checkboxes-permissions.ts';
import enableSidebarPanelCollapse from './admin/enable-sidebar-panel-collapse.ts';
import enableTagsField from './admin/enable-tags-field.ts';
import enablePreviewWindow from './admin/preview-window.ts';
import enableSetContentLocale from './admin/set-content-locale.ts';
import Slug from './admin/slug.ts';
import toast from './admin/toast.ts';
import FileField from './components/FileField.vue';
import FileManager from './components/FileManager.vue';
import FileManagerContent from './components/FileManagerContent.vue';
import FilesField from './components/FilesField.vue';
import History from './components/History.vue';
import ImageCropper from './components/ImageCropper.vue';
import ItemList from './components/ItemList.vue';
import ItemListCheckbox from './components/ItemListCheckbox.vue';
import ItemListColumnHeader from './components/ItemListColumnHeader.vue';
import ItemListEditLink from './components/ItemListEditLink.vue';
import ItemListPositionInput from './components/ItemListPositionInput.vue';
import ItemListShowButton from './components/ItemListShowButton.vue';
import ItemListStatusButton from './components/ItemListStatusButton.vue';
import ItemListTree from './components/ItemListTree.vue';
import PageMenulinksStatus from './components/PageMenulinksStatus.vue';
import TiptapEditor from './components/tiptap/TiptapEditor.vue';
import UserPasskeys from './components/UserPasskeys.vue';
import useHelpers from './composables/useHelpers.ts';

// import Repeater from './components/Repeater.vue';

window.browserSupportsWebAuthn = browserSupportsWebAuthn;
window.startAuthentication = startAuthentication;
window.startRegistration = startRegistration;

const messages = {
    en: { ...coreEn, ...en },
    es: { ...coreEs, ...es },
    fr: { ...coreFr, ...fr },
};
const i18n = new createI18n({
    legacy: false,
    locale: window.TypiCMS?.locale ?? document.documentElement.lang,
    messages,
});

const emitter = mitt();
window.emitter = emitter;

const { formatDate, formatDateTime, formatDateRange, $can } = useHelpers();

const app = createApp()
    .component('DndProvider', DnDProvider)
    .component('ItemListColumnHeader', ItemListColumnHeader)
    .component('ItemList', ItemList)
    .component('ItemListTree', ItemListTree)
    .component('ItemListStatusButton', ItemListStatusButton)
    .component('ItemListEditLink', ItemListEditLink)
    .component('ItemListShowButton', ItemListShowButton)
    .component('ItemListCheckbox', ItemListCheckbox)
    .component('ItemListPositionInput', ItemListPositionInput)
    .component('History', History)
    .component('PageMenulinksStatus', PageMenulinksStatus)
    .component('FileManager', FileManager)
    .component('FileManagerContent', FileManagerContent)
    .component('FileField', FileField)
    .component('FilesField', FilesField)
    .component('ImageCropper', ImageCropper)
    // .component('Repeater', Repeater)
    .component('UserPasskeys', UserPasskeys)
    .component('TiptapEditor', TiptapEditor)
    .use(i18n);
app.config.globalProperties.emitter = emitter;
app.config.globalProperties.formatDate = formatDate;
app.config.globalProperties.formatDateRange = formatDateRange;
app.config.globalProperties.formatDateTime = formatDateTime;
app.config.globalProperties.$can = $can;
app.mount('#app');

window.toast = toast;
window.TomSelect = TomSelect;
enablePreviewWindow();
enableSetContentLocale();
enableSidebarPanelCollapse();
enableCheckboxesPermissions();
enableTagsField();

document.querySelectorAll('[data-slug]').forEach((item) => new Slug(item));
