<template>
    <PanelItem :index="index" :field="field">
        <template #value>
            <div v-for="(map, locale) in field.value" :key="locale" class="fs-detail">
                <strong>{{ locale }}</strong>
                <ul v-if="Object.keys(map).length">
                    <li v-for="(text, key) in map" :key="key"><code>{{ key }}</code>: {{ text }}</li>
                </ul>
                <span v-else>—</span>
            </div>
        </template>
    </PanelItem>
</template>

<script>
export default {
    props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],
}
</script>
