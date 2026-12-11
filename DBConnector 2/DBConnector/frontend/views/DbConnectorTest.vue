<template>
    <v-container class="mt-5">
        <v-card class="mx-auto my-auto">
            <v-card-text>
                <strong style="font-size: 1.25rem; line-height: 1.5">API Test</strong>
                <p style="font-size: 1.1rem; line-height: 1.5">This is a minimal Vue component for debugging purposes.</p>
                <v-divider class="mt-5 mb-5"></v-divider>
                <v-row class="my-auto">
                    <strong style="font-size: 1.1rem; line-height: 1.5" class="mx-2 my-auto">Pre-existing Database APIs</strong>
                    <v-spacer></v-spacer>
                    <v-btn @click="getConnection" color="secondary" class="mx-2">Connection info</v-btn>
                    <v-btn @click="getDatabaseStructure" color="primary" class="mx-2">Database structure</v-btn>
                    <v-btn @click="sendQuery" color="success" class="mx-2">Query §21-Database</v-btn>
                </v-row>
                <v-divider class="mt-5 mb-5"></v-divider>
                <v-row class="my-auto">
                    <strong style="font-size: 1.1rem; line-height: 1.5" class="mx-2 my-auto">Query Storage APIs</strong>
                    <v-spacer></v-spacer>
                    <v-btn @click="getSavedQueries" color="primary" class="mx-2 my-auto">Get all queries</v-btn>
                    <v-divider vertical class="mx-5"></v-divider>
                    <v-text-field
                        v-model="id"
                        label="ID"
                        id="id"
                        class="mx-2 my-auto"
                    ></v-text-field>
                    <v-btn @click="updateFavorite" color="warning" class="mx-2 my-auto">Set to Favorite</v-btn>
                    <v-btn @click="deleteQuery" color="error" class="mx-2 my-auto">
                        Delete a query 
                        <v-icon>mdi-trash-can-outline</v-icon>
                    </v-btn>
                </v-row>
                <v-row class="mt-5">
                    <v-checkbox label="is_favorite" v-model="value" class="mx-2 my-auto"></v-checkbox>
                    <v-text-field
                        v-model="name"
                        label="name"
                        id="name"
                        class="mx-2 my-auto"
                    ></v-text-field>
                    <v-text-field
                        v-model="query"
                        label="query"
                        id="query"
                        class="mx-2 my-auto"
                    ></v-text-field>
                    <v-btn @click="saveQuery" color="success" class="mx-2 my-auto">Save a query</v-btn>
                </v-row>
                <v-divider class="mt-5 mb-5"></v-divider>
                <v-row class="my-auto">
                    <strong style="font-size: 1.1rem; line-height: 1.5" class="mx-2 my-auto">New Database-APIs</strong>
                    <v-spacer></v-spacer>
                    <v-textarea
                        v-model="request"
                        label="json"
                        id="json"
                        class="mx-2 my-auto"
                    ></v-textarea>
                    <v-btn @click="createQuery" color="success" class="mx-2">JSON to SQL</v-btn>
                </v-row>
                <v-btn @click="back" color="blue-grey" class="float-left my-5">Back</v-btn>
            </v-card-text>
        </v-card>
        <v-card class="mx-auto my-5">
            <v-card-text>
                <p style="font-size: 1.1rem; line-height: 1.5">{{ message }}</p>                   
            </v-card-text>             
        </v-card> 
        <div v-if="data_received" ref="tableCard" class="mx-auto mt-10">
            <v-card>
                <v-card-text>
                    <p class="display-1 text--primary">
                        {{ t("db_connector.query.output") }}
                    </p>
                    <v-data-table :headers="headers.items" :items="query_items.items" :fixed-header="true"
                        :search="search" :mobile-breakpoint="0" :footer-props="{
                            'items-per-page-text': t('global.items_per_page_text'),
                        }">
                    </v-data-table>
                </v-card-text>
            </v-card>
        </div>  
    </v-container>
</template>

<script>
import { errorHandler, internalErrorHandler } from '@/composables/useAlert'
import { ref, reactive } from "vue"
import { call } from '@/composables/useCall'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
export default {
    setup () {
        const {t} = useI18n({});
        const message = ref("This is where the output goes");
        const route = useRoute();
        const router = useRouter();
        const value = ref(true);
        const query = ref("");
        const name = ref("");
        const id = ref();
        const data_received = ref(false);
        const query_items = reactive({ items: [] });
        const headers = reactive({ items: [] });
        const search = ref("");
        const request = ref("");

        /**
         * Get the data to the current connection from the server
         */
        const getConnection = () => {
            call({
                method: "get",
                url: `/api/tool/connector/${route.params.id}`,
            })
            .then((response) => {
                message.value = response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        /**
         * Get the structure of the Database from the server to display to the user.
         */
        const getDatabaseStructure = () => {
            call({
                method: "get",
                url: `/api/tool/connector/${route.params.id}/tables`,
            })
            .then((response) => {
                message.value = response.data;
            })
            .catch((error) => {
                if(error.response.data == 'Failed to connect to database.') {
                    let err = []
                    err.title = error.response.statusText
                    err.message = error.response.data
                    internalErrorHandler(err)
                } else {
                    errorHandler(error);
                }
            })
        };

        /**
         * Send Query to server
         */
        const sendQuery = () => {
            call({
                method: "post",
                url: `/api/tool/connector/query/${route.params.id}`,
                data: {
                    query: "SELECT * FROM fall WHERE \"KH-internes-Kennzeichen\" = 1",
                },
            })
            .then((response) => {
                message.value = response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        const back = () => {
            router.go(-1)
        };

        /**
         * Get all saved Queries
         */
        const getSavedQueries = () => {
            call({
                method: "get",
                url: `/api/tool/connector/queries/${route.params.id}`,
            })
            .then((response) => {
                message.value = response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        /**
         * Save a Query
         */
        const saveQuery = () => {
            call({
                method: "post",
                url: `/api/tool/connector/queries/${route.params.id}`,
                data: {
                    name: name.value,
                    query: query.value,
                    is_favorite: value.value,
                }
            })
            .then((response) => {
                message.value = response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        /**
         * Delete a Query
         */
        const deleteQuery = () => {
            call({
                method: "delete",
                url: `/api/tool/connector/queries/${id.value}`,
            })
            .then((response) => {
                message.value = "Rows affected " + response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        }

        /**
         * Update the is_favorite column
         */
        const updateFavorite = () => {
            call({
                method: "put",
                url: `/api/tool/connector/queries/${id.value}`,
                data: {
                    new_state: true,
                }
            })
            .then((response) => {
                message.value = "Rows affected " + response.data;
            })
            .catch((error) => {
                errorHandler(error);
            });
        }

         /**
         * Send Query to server
         */
        const createQuery = () => {
            data_received.value = false;
            headers.items = [];
            call({
                method: "post",
                url: `/api/tool/connector/build/${route.params.id}`,
                data : JSON.parse(request.value)
            })
            .then((response) => {
                if (typeof response.data[0] === "string") {
                    errorHandler(response.data[0]);
                    return;
                }
                query_items.items = response.data;
                Object.keys(query_items.items[0]).forEach((key) => {
                    headers.items.push({ title: key, key: key, class: 'fw-bold'});
                });
                data_received.value = true;
            })
            .catch((error) => {
                if (
                    error.response &&
                    error.response.status === 422 &&
                    error.response.data &&
                    error.response.data.error
                ) {
                    let err = {};
                    err.title = error.response.statusText;
                    err.message = error.response.data.error;
                    internalErrorHandler(err);
                } else {
                    errorHandler(error);
                }
            });
        };

        return {
            getConnection,
            getDatabaseStructure,
            getSavedQueries,
            sendQuery,
            deleteQuery,
            updateFavorite,
            back,
            message,
            request,
            value,
            saveQuery,
            name, 
            query,
            id,
            data_received,
            query_items,
            headers,
            createQuery,
            search,
            t
        };
    },
}
</script>
