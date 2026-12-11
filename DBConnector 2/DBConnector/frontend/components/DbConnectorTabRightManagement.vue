<template>
    <v-container>
        <v-data-table
            :headers="headers"
            :items="rights.items"
            :search="search"
            :mobile-breakpoint="0"
            item-key="id"
            :expanded="expanded"
            show-expand
            single-expand
            :footer-props="{
                'items-per-page-text': t('global.items_per_page_text'),
            }"
        >
            <template v-slot:item="row">
                <db-connector-item-right-table
                    :row="row"
                    :is_expanded="checkExpand(row.item.id)"
                ></db-connector-item-right-table>
            </template>
            <template v-slot:expanded-row="{ columns, item }">
                <td :colspan="columns.length">
                    <db-connector-container-right-management
                        :right="item"
                        :users="users.items"
                    ></db-connector-container-right-management>
                </td>
            </template>
        </v-data-table>
    </v-container>
</template>
<script>
import { computed, onMounted, reactive, ref, inject } from "vue"
import { useDisplay } from 'vuetify'
import { useI18n } from 'vue-i18n'
import { call } from '@/composables/useCall'
import { errorHandler } from '@/composables/useAlert'
import { useRoute } from 'vue-router'
export default {
    setup(props, vm) {
        const { mdAndUp } = useDisplay()
        const {t} = useI18n({})
        const route = useRoute()
        const emitter = inject('emitter')
        const search = ref("")
        const rights = reactive({ items: [] })
        const users = reactive({ items: [] })
        const expanded = ref([])

        /**
         * Domain table header dependent on the curren display breakpoint
         *
         * @returns {array}
         */
        const headers = computed(() => {
            let headers = [
                {
                    title: t("db_connector.edit.right_name"),
                    key: "name",
                },
            ];
            if (mdAndUp.value)
                headers.push({
                    title: t("db_connector.edit.right_description"),
                    key: "description",
                });
            headers.push({
                title: t("global.table_col_actions"),
                key: "actions",
                filterable: false,
                sortable: false,
            });
            return headers;
        });

        /**
         * Checks if the item is expanded and returns the fitting value
         *
         * @param {number} id is the id of the checked item
         * @returns {boolean}
         */
        const checkExpand = (id) => {
            if (expanded.value.length < 1) return false;
            if (expanded.value[0] == id) return true;
            return false;
        };
        /**
         * Expand and Collapse Items Depending if they are already open or not
         *
         * @param {object} item is the groups card that will be expanded
         */
        const expandToggle = (item) => {
            if (expanded.value.includes(item.id)) {
                expanded.value = [];
            } else {
                expanded.value = [item.id];
            }
        };
        /**
         * Get the Rights of the connection
         */
        const getRights = () => {
            call({
                method: "get",
                url: `/api/tool/connector/${route.params.id}/rights`,
            })
            .then((response) => {
                rights.items = response.data.rights;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };
        /**
         * get the that have acces to the module
         */
        const getUsers = () => {
            call({
                method: "get",
                url: "/api/tool/connector/users",
            })
            .then((response) => {
                users.items = response.data.connectorUsers;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        onMounted(() => {
            getRights();
            getUsers();
            emitter.on("expand_click", (item) => expandToggle(item));
        });

        return {
            // return data
            search,
            rights,
            users,
            expanded,
            // return computed
            headers,
            // return methods
            checkExpand,
            expandToggle,
            t,
        };
    },
};
</script>
