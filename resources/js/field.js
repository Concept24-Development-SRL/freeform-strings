import FormField from './components/FormField'
import DetailField from './components/DetailField'

Nova.booting((app) => {
    app.component('form-freeform-strings', FormField)
    app.component('detail-freeform-strings', DetailField)
})
