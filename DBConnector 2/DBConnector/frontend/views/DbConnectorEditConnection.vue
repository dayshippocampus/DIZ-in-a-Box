<template>
    <v-container class="mt-5">
        <v-card class="mx-auto">
            <v-card-text>
                <p style="font-size: 1.25rem; line-height: 1.5">
                    {{ t("db_connector.edit.title") }}
                </p>
                <v-tabs v-model="tab" align-tabs="center">
                    <v-tab v-for="item in items" :key="item">
                        {{ item }}
                    </v-tab>
                </v-tabs>
                <v-window v-model="tab">
                    <v-window-item>
                        <db-connector-tab-information
                            :connection="connection"
                        ></db-connector-tab-information>
                    </v-window-item>
                    <v-window-item>
                        <db-connector-tab-right-management></db-connector-tab-right-management>
                    </v-window-item>
                </v-window>
                <v-col>
                    <v-row>
                        <v-btn @click="back"                             color="blue-grey"
                            class="text-white">
                            {{ t("db_connector.general.back") }}
                        </v-btn>
                        <v-spacer></v-spacer>
                        <v-btn v-if="tab==0" color="success" @click="saveChanges">
                            {{ t("db_connector.edit.save") }}
                        </v-btn>
                    </v-row>
                </v-col>
            </v-card-text>
        </v-card>
    </v-container>
</template>
<script>
import { computed, onMounted, ref } from "vue";
import { useI18n } from 'vue-i18n'
import { call } from '@/composables/useCall'
import { errorHandler, successHandler } from '@/composables/useAlert'
import { useRoute, useRouter } from 'vue-router'
export default {
    setup(props, vm) {
        const {t} = useI18n({})
        const route = useRoute()
        const router = useRouter()
        const connection = ref({});
        const tab = ref(0);

        /**
         * Tab title items
         *
         * @returns {array}
         */
        const items = computed(() => {
            let items = [
                t("db_connector.edit.connection"),
                t("db_connector.edit.rights"),
            ];
            return items;
        });

        /**
         * Get the data to the current connection from the server
         */
        const getConnectionData = () => {
            call({
                method: "get",
                url: `/api/tool/connector/${route.params.id}`,
            })
            .then((response) => {
                connection.value = response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };
        /**
         * Save chanegs to server
         */
        const saveChanges = () => {
            call({
                method: "put",
                url: `/api/tool/connector/${connection.value.id}`,
                data: connection.value,
            })
            .then(() => {
                successHandler(
                    t("db_connector.edit.success")
                );
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        /**
         * Go to Pervious Page
         */
        const back = () => {
            router.go(-1);
        };

        onMounted(() => {
            getConnectionData();
        });

        return {
            // return data
            connection,
            items,
            tab,
            // return methods
            saveChanges,
            back,
            t,
        };
    },
};
</script>
