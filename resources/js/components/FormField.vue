<template>
    <DefaultField :field="field" :errors="errors" :show-help-text="showHelpText" :full-width-content="true">
        <template #field>
            <div class="fs">
                <div class="fs-tabs" role="tablist">
                    <button
                        v-for="(label, locale) in field.locales"
                        :key="locale"
                        type="button"
                        role="tab"
                        class="fs-tab"
                        :class="{ 'fs-tab--active': locale === activeLocale }"
                        @click="activeLocale = locale"
                    >
                        {{ String(locale).toUpperCase() }}
                        <span v-if="missingFor(locale).length" class="fs-badge fs-badge--warn">{{ missingFor(locale).length }}</span>
                    </button>
                </div>

                <p v-if="!keys.length" class="fs-empty">
                    Nu există tokeni <code>{{ tokenExample }}</code> în HTML. Adaugă-i în câmpul HTML și apar aici.
                </p>

                <div v-for="key in keys" :key="key" class="fs-row">
                    <label class="fs-label" :for="`fs-${key}`">
                        <code>{{ key }}</code>
                        <span v-if="isMissing(activeLocale, key)" class="fs-badge fs-badge--warn">lipsă</span>
                    </label>
                    <textarea
                        v-if="useTextarea(activeLocale, key)"
                        :id="`fs-${key}`"
                        class="form-control form-input form-control-bordered fs-input"
                        rows="3"
                        :value="valueOf(activeLocale, key)"
                        @input="setValue(activeLocale, key, $event.target.value)"
                    ></textarea>
                    <input
                        v-else
                        :id="`fs-${key}`"
                        type="text"
                        class="w-full form-control form-input form-control-bordered"
                        :value="valueOf(activeLocale, key)"
                        @input="setValue(activeLocale, key, $event.target.value)"
                    />
                </div>

                <div v-if="unusedFor(activeLocale).length" class="fs-unused">
                    <div v-for="key in unusedFor(activeLocale)" :key="key" class="fs-row">
                        <label class="fs-label">
                            <code>{{ key }}</code>
                            <span class="fs-badge">neutilizată</span>
                            <button type="button" class="fs-link" @click="removeKey(activeLocale, key)">Șterge</button>
                        </label>
                        <div class="fs-unused-value">{{ valueOf(activeLocale, key) }}</div>
                    </div>
                </div>

                <div class="fs-actions" v-if="activeLocale !== field.defaultLocale">
                    <button type="button" class="fs-btn" :disabled="translating" @click="translateFromDefault(false)">
                        {{ translating ? 'Se traduce…' : `Traduce câmpurile goale din ${String(field.defaultLocale).toUpperCase()} (AI)` }}
                    </button>
                    <button type="button" class="fs-link" :disabled="translating" @click="translateFromDefault(true)">Suprascrie tot cu traducerea AI</button>
                    <span v-if="notice" class="fs-notice">{{ notice }}</span>
                </div>

                <details class="fs-advanced">
                    <summary>Avansat (JSON)</summary>
                    <textarea
                        class="form-control form-input form-control-bordered fs-json"
                        rows="10"
                        :value="jsonDraft"
                        spellcheck="false"
                        @input="onJsonInput($event.target.value)"
                    ></textarea>
                    <p v-if="jsonError" class="fs-error">{{ jsonError }}</p>
                    <p v-else class="fs-hint">{ "ro": { "cheie": "text" }, "en": { … } } — modificările valide se aplică imediat în câmpurile de mai sus.</p>
                </details>
            </div>
        </template>
    </DefaultField>
</template>

<script>
import { FormField, HandlesValidationErrors } from 'laravel-nova'
import { extractKeys, isLong } from '../keys'

export default {
    mixins: [FormField, HandlesValidationErrors],

    props: ['resourceName', 'resourceId', 'field'],

    data() {
        return {
            values: {},
            html: '',
            activeLocale: null,
            jsonDraft: '',
            jsonError: null,
            jsonFocused: false,
            translating: false,
            notice: '',
            models: null,
            tokenExample: '{' + '{s:cheie}' + '}',
        }
    },

    computed: {
        keys() {
            return extractKeys(this.html)
        },
    },

    watch: {
        values: {
            deep: true,
            handler() {
                if (!this.jsonFocused) {
                    this.jsonDraft = JSON.stringify(this.cleaned(), null, 2)
                }
                // Event contract with the FreeformPreview field: state out, `freeform-strings:set` in.
                Nova.$emit('freeform-strings:state', { values: this.cleaned() })
            },
        },
    },

    created() {
        this.html = this.field.html || ''
        this.activeLocale = this.field.defaultLocale in (this.field.locales || {}) ? this.field.defaultLocale : Object.keys(this.field.locales || {})[0]
        Nova.$on('html-change', this.onHtmlChange)
        Nova.$on('freeform-strings:set', this.onSet)
    },

    beforeUnmount() {
        Nova.$off('html-change', this.onHtmlChange)
        Nova.$off('freeform-strings:set', this.onSet)
    },

    methods: {
        setInitialValue() {
            const stored = this.field.value || {}
            const values = {}
            Object.keys(this.field.locales || {}).forEach((locale) => {
                values[locale] = { ...(stored[locale] || {}) }
            })
            this.values = values
            this.value = values
            this.jsonDraft = JSON.stringify(this.cleaned(), null, 2)
            Nova.$emit('freeform-strings:state', { values: this.cleaned() })
        },

        onSet(payload) {
            const next = {}
            Object.keys(this.field.locales || {}).forEach((locale) => {
                next[locale] = { ...((payload.values || {})[locale] || {}) }
            })
            this.values = next
        },

        onHtmlChange(html) {
            this.html = typeof html === 'string' ? html : ''
        },

        valueOf(locale, key) {
            return (this.values[locale] || {})[key] ?? ''
        },

        setValue(locale, key, text) {
            this.values[locale] = { ...(this.values[locale] || {}), [key]: text }
        },

        useTextarea(locale, key) {
            return isLong(this.valueOf(locale, key))
        },

        isMissing(locale, key) {
            return String(this.valueOf(locale, key)).trim() === ''
        },

        missingFor(locale) {
            return this.keys.filter((key) => this.isMissing(locale, key))
        },

        unusedFor(locale) {
            return Object.keys(this.values[locale] || {}).filter((key) => !this.keys.includes(key))
        },

        removeKey(locale, key) {
            const next = { ...(this.values[locale] || {}) }
            delete next[key]
            this.values[locale] = next
        },

        // Keys of the HTML first (in order of appearance), then the unused ones; empty values dropped — the server does the same.
        cleaned() {
            const out = {}
            Object.keys(this.values).forEach((locale) => {
                const map = this.values[locale] || {}
                const ordered = [...this.keys.filter((k) => k in map), ...Object.keys(map).filter((k) => !this.keys.includes(k))]
                out[locale] = {}
                ordered.forEach((key) => {
                    if (String(map[key] ?? '').trim() !== '') {
                        out[locale][key] = map[key]
                    }
                })
            })
            return out
        },

        onJsonInput(text) {
            this.jsonDraft = text
            this.jsonFocused = true
            try {
                const parsed = JSON.parse(text || '{}')
                if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) {
                    throw new Error('Trebuie un obiect {limbă: {cheie: text}}.')
                }
                const values = {}
                Object.keys(this.field.locales || {}).forEach((locale) => {
                    values[locale] = { ...(parsed[locale] || {}) }
                })
                this.values = values
                this.jsonError = null
            } catch (e) {
                this.jsonError = 'JSON invalid: ' + e.message
            }
            this.$nextTick(() => {
                this.jsonFocused = false
            })
        },

        async loadModel() {
            if (this.models) {
                return this.models
            }
            const response = await Nova.request().get('/concept24/translate-with-ai-text/models')
            const flat = Object.values(response.data.models || {}).flat()
            this.models = (flat.find((m) => /flash/i.test(m.id)) || flat[0] || {}).id || ''
            return this.models
        },

        // Reuses the nova-astrotranslatable-ai endpoint: one call per key returns the text in every other locale.
        async translateFromDefault(overwrite) {
            const source = this.field.defaultLocale
            const target = this.activeLocale
            if (overwrite && !window.confirm('Suprascrii textele din ' + target.toUpperCase() + ' cu traducerea AI?')) {
                return
            }
            this.translating = true
            this.notice = ''
            try {
                const model = await this.loadModel()
                let done = 0
                for (const key of this.keys) {
                    const text = this.valueOf(source, key)
                    if (!text.trim() || (!overwrite && !this.isMissing(target, key))) {
                        continue
                    }
                    const response = await Nova.request().post('/concept24/translate-with-ai-text/translate-text', {
                        text,
                        lang_source: source,
                        model,
                    })
                    const translation = response.data.translation || {}
                    if (response.data.success === false || !translation[target]) {
                        throw new Error(response.data.message || 'Traducerea a eșuat.')
                    }
                    this.setValue(target, key, translation[target])
                    if (!overwrite) {
                        Object.keys(translation).forEach((locale) => {
                            if (locale !== target && locale in this.values && translation[locale] && this.isMissing(locale, key)) {
                                this.setValue(locale, key, translation[locale])
                            }
                        })
                    }
                    done++
                }
                this.notice = done ? `${done} câmpuri traduse.` : 'Nimic de tradus.'
            } catch (e) {
                this.notice = e.message || 'Traducerea a eșuat.'
            } finally {
                this.translating = false
            }
        },

        fill(formData) {
            formData.append(this.fieldAttribute, JSON.stringify(this.cleaned()))
        },
    },
}
</script>

<style scoped>
.fs-tabs { display: flex; gap: 4px; margin-bottom: 12px; border-bottom: 1px solid rgba(128, 128, 128, 0.3); }
.fs-tab { padding: 6px 14px; border: 0; background: transparent; cursor: pointer; font-weight: 600; opacity: 0.6; border-bottom: 2px solid transparent; }
.fs-tab--active { opacity: 1; border-bottom-color: rgb(var(--colors-primary-500, 59 130 246)); }
.fs-row { margin-bottom: 12px; }
.fs-label { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; font-size: 12px; }
.fs-badge { padding: 1px 6px; border-radius: 8px; font-size: 11px; background: rgba(128, 128, 128, 0.25); }
.fs-badge--warn { background: rgba(245, 158, 11, 0.3); }
.fs-input { min-height: 72px; width: 100%; resize: vertical; }
.fs-unused { margin-top: 16px; padding-top: 8px; border-top: 1px dashed rgba(128, 128, 128, 0.4); opacity: 0.8; }
.fs-unused-value { font-size: 13px; opacity: 0.8; white-space: pre-wrap; }
.fs-link { border: 0; background: none; cursor: pointer; text-decoration: underline; font-size: 12px; }
.fs-btn { padding: 6px 12px; border: 1px solid rgba(128, 128, 128, 0.5); border-radius: 6px; background: transparent; cursor: pointer; }
.fs-actions { display: flex; align-items: center; gap: 12px; margin-top: 12px; flex-wrap: wrap; }
.fs-notice, .fs-hint { font-size: 12px; opacity: 0.7; }
.fs-error { color: #dc2626; font-size: 12px; }
.fs-advanced { margin-top: 16px; }
.fs-advanced summary { cursor: pointer; font-size: 13px; opacity: 0.8; }
.fs-json { font-family: monospace; font-size: 12px; margin-top: 8px; width: 100%; }
.fs-empty { opacity: 0.7; }
</style>
