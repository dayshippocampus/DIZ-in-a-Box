<template>
    <v-container class="mt-5">
        <v-card class="mx-auto">
            <v-card-text>
                <v-row>
                    <v-col>
                        <p style="font-size: 1.25rem; line-height: 1.5">
                            {{ t("db_connector.index.title") }}
                        </p>
                    </v-col>
                    <v-col>
                        <v-btn
                            v-if="user.active_domain"
                            class="float-right"
                            @click="redirect('dbconnector_create')"
                            icon
                            color="green darken-2"
                        >
                            <v-icon>mdi-plus</v-icon>
                        </v-btn>
                    </v-col>
                </v-row>
                <v-text-field
                    v-model="search"
                    append-icon="mdi-magnify"
                    :label="t('global.search')"
                    single-line
                    hide-details
                    variant="underlined"
                ></v-text-field>
                <v-data-table
                    :headers="headers"
                    :items="connections.items"
                    :loading="loading"
                    loading-text="Loading... Please wait"
                    :search="search"
                    :mobile-breakpoint="0"
                    :footer-props="{
                        'items-per-page-text': t('global.items_per_page_text'),
                    }"
                    ><template v-slot:item="row">
                        <db-connector-item-index-table
                            :row="row"
                        ></db-connector-item-index-table>
                    </template>
                </v-data-table>
            </v-card-text>
        </v-card>
    </v-container>
</template>
<script>
import { computed, onMounted, reactive, ref, inject } from "vue"
import { useDisplay } from 'vuetify'
import { useI18n } from 'vue-i18n'
import { useStore } from "vuex"
import { call } from '@/composables/useCall'
import { errorHandler } from '@/composables/useAlert'
import { useRoute, useRouter } from 'vue-router'
export default {
    setup(props, vm) {
        const { smAndUp, lgAndUp } = useDisplay()
        const user = useStore().getters.user
        const {t} = useI18n({})
        const route = useRoute()
        const router = useRouter()
        const emitter = inject("emitter")
        const search = ref(null);
        const loading = ref(false);
        const connections = reactive({
            items: [],
        });

        /**
         * Table header depending on current breakpoint
         *
         * @returns {array}
         */
        const headers = computed(() => {
            let headers = [
                { title: t("global.table_col_id"), key: "id" },
                { title: t("global.table_col_name"), key: "name" },
            ];

            if (smAndUp.value)
                headers.push({
                    title: t("global.description"),
                    key: "description",
                });
            if (lgAndUp.value)
                headers.push({
                    title: t("db_connector.index.last_accessed"),
                    key: "last_accessed",
                });

            headers.push({
                title: t("global.table_col_actions"),
                key: "actions",
                sortable: false,
                filterable: false,
            });
            return headers;
        });

        /**
         * Get List of Connections that can be accessed or managed
         *
         */
        const getConnections = () => {
            call({
                method: "get",
                url: "/api/tool/connector",
            })
            .then((response) => {
                response.data.manage.forEach((managable) => {
                    managable["manageable"] = true;
                    connections.items.push(managable);
                });
                const existingIds = new Set(connections.items.map(item => item.id));
                connections.items.concat(response.data.query);
                // Filter query connections to only include ones not already in items
                const filteredQuery = response.data.query.filter(queryItem => !existingIds.has(queryItem.id));
                // Add filtered query items
                connections.items = connections.items.concat(filteredQuery);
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

        onMounted(() => {
            getConnections();
            emitter.on("item_deleted", (deleted_id) => {
                connections.items = connections.items.filter(
                    (connection) => connection.id !== deleted_id
                );
            });
        });

        return {
            // return data
            user,
            search,
            loading,
            connections,
            // return computed
            headers,
            // return methods
            redirect,
            t,
        };
    },
};
</script>
