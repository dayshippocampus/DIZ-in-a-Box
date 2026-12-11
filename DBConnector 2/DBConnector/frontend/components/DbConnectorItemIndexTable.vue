<template>
    <tr 
        class="cursor-pointer"
        @click.stop="redirect('dbconnector_query', row.item.id)"
    >
        <td>{{ row.item.id }}</td>
        <td>{{ row.item.db_name }}</td>
        <td v-if="smAndUp">{{ row.item.description }}</td>
        <td v-if="lgAndUp">{{ row.item.last_accessed }}</td>
        <td>
            <v-btn icon color="secondary" variant="text" @click.stop="redirect('dbconnector_gui')">
                <v-icon>mdi-account-hard-hat-outline</v-icon>
            </v-btn>
            <v-btn icon color="secondary" variant="text" @click.stop="redirect('dbconnector_test')">
                <v-icon>mdi-api</v-icon>
            </v-btn>
            <v-btn icon color="primary" variant="text" @click.stop="redirect('dbconnector_query')">
                <v-icon>mdi-database-search-outline</v-icon>
            </v-btn>
            <v-btn
                v-if="row.item.manageable"
                icon
                color="warning"
                variant="text"
                @click.stop="redirect('dbconnector_edit')"
            >
                <v-icon>mdi-pencil-outline</v-icon>
            </v-btn>
            <v-btn
                v-if="row.item.manageable"
                icon
                color="error"
                variant="text"
                @click.stop="show_delete = true"
            >
                <v-icon>mdi-trash-can-outline</v-icon>
            </v-btn>
            <v-dialog v-model="show_delete" width="500">
                <v-card>
                    <v-card-title class="text-h5 error white--text">
                        {{ t("db_connector.general.delete_title") }}
                    </v-card-title>

                    <v-card-text>
                        {{ t("db_connector.general.delete_message") }}
                    </v-card-text>

                    <v-divider></v-divider>

                    <v-card-actions>
                        <v-spacer></v-spacer>
                        <v-btn @click.stop="show_delete = !show_delete">
                            {{ t("db_connector.general.cancel") }}
                        </v-btn>
                        <v-btn color="error" @click.stop="deleteConnection()">
                            {{ t("db_connector.general.delete") }}
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-dialog>
        </td>
    </tr>
</template>
<script>
import { ref, inject } from "vue"
import { useDisplay } from 'vuetify'
import { useI18n } from 'vue-i18n'
import { call } from '@/composables/useCall'
import { errorHandler, successHandler } from '@/composables/useAlert'
import { useRouter } from 'vue-router'
export default {
    props: {
        row: Object,
    },
    setup(props, vm) {
        const { smAndUp, lgAndUp } = useDisplay()
        const emitter = inject('emitter')
        const {t} = useI18n({})
        const router = useRouter()
        const sending = ref(false)
        const show_delete = ref(false)

        /**
         * delete the dataset from the plattform
         */
        const deleteConnection = () => {
            call({
                url: `/api/tool/connector/${props.row.item.id}`,
                method: "delete",
            })
            .then(() => {
                successHandler(
                    t("db_connector.general.delete_success", {
                        'msg': props.row.item.db_name,
                    })
                );
                emitter.emit("item_deleted", props.row.item.id);
                show_delete.value = false;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        /**
         * Go to needed Page
         *
         * @param {String} route_name is the name of the route that has to bee opened
         */
        const redirect = (route_name) => {
            return router
                .push({
                    name: route_name,
                    params: { id: props.row.item.id },
                })
                .catch((error) => {
                    if (
                        error.name !== "NavigationDuplicated" &&
                        !error.message.includes(
                            "Avoided redundant navigation to current location"
                        )
                    ) {
                        errorHandler(error);
                    }
                });
        };

        return {
            // return data
            smAndUp,
            lgAndUp,
            sending,
            show_delete,
            // return methods
            redirect,
            deleteConnection,
            t,
        };
    },
};
</script>
