<template>
    <tr>
        <td>{{ row.item.name }}</td>
        <td v-if="row.item.description">{{ row.item.description }}</td>

        <td>
            <v-btn @click="saveChanges()" :loading="sending" :disabled="!row_object[`${row.item.id}is_updated`]" icon
                variant="text" color="success">
                <v-icon>mdi-floppy</v-icon>
            </v-btn>
            <v-btn icon variant="text" @click="expandItem(row.item)">
                <v-icon :class="[is_expanded ? 'transition rotate' : 'transition']">
                    mdi-chevron-down
                </v-icon>
            </v-btn>
        </td>
    </tr>
</template>
<script>
import { inject, ref, reactive, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { call } from '@/composables/useCall'
import { errorHandler, successHandler } from '@/composables/useAlert'
import { useI18n } from 'vue-i18n'
export default {
    props: {
        row: Object,
        is_expanded: Boolean,
    },
    setup(props) {
        const {t} = useI18n({})
        const route = useRoute()
        const row_object = ref({});
        const updated_row = ref({});
        const emitter = inject('emitter')
        const selected_dbconnector_rights = reactive({ items: [] });
        const sending = ref(false);

        /**
         * Expand and Collapse Items Depending if they are already open or not
         *
         * @param {object} item is the users card that will be expanded
         */
        const expandItem = (item) => {
            emitter.emit("expand_click", item);
        };

        /**
         * Save Updates to the Server
         */
        const saveChanges = () => {
            sending.value = true
            call({
                method: "put",
                url: `/api/tool/connector/${route.params.id}/manage/${updated_row.value[0]}`,
                data: {
                    users: selected_dbconnector_rights.items,
                },
            })
                .then(() => {
                    successHandler(
                        t('db_connector.edit.right_success')
                    );

                    row_object.value[`${updated_row.value[0]}is_updated`] = false;

                })
                .catch((error) => {
                    errorHandler(error);
                })
                .finally(() => {
                    sending.value = false;
                });
        };


        onMounted(() => {
            emitter.on('db_connector_right_updated', (emitted_data) => {
                // parse selected rights
                selected_dbconnector_rights.items =
                    emitted_data[0];
                // parse emitted object
                updated_row.value = [emitted_data[1]]
                // set updated value to true
                row_object.value[`${emitted_data[1]}is_updated`] = true;
            });
        });




        return {
            // return data
            row_object,
            sending,
            // return method
            expandItem,
            saveChanges
        };
    },
};
</script>

