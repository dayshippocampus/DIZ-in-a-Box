<template>
    <v-container class="mt-5">
        <v-card class="mx-auto">
            <v-card-text>
                <p style="font-size: 1.25rem; line-height: 1.5">
                    {{ t("db_connector.create.title") }}
                </p>
                <v-form ref="form" v-model="valid" lazy-validation>
                    <v-row>
                        <v-col
                            v-for="(input, i) in inputs"
                            :key="i"
                            :cols="input.cols"
                        >
                            <v-text-field
                                v-model="input.data"
                                :rules="rules[`${input.rules}`]"
                                :label="input.label"
                                :type="
                                    input.type === 'password'
                                        ? input.show
                                            ? 'text'
                                            : 'password'
                                        : input.type
                                "
                                required
                                :append-icon="
                                    input.type == 'password'
                                        ? input.show
                                            ? 'mdi-eye'
                                            : 'mdi-eye-off'
                                        : ''
                                "
                                @click:append="togglePwd(i)"
                                variant="underlined"
                            ></v-text-field>
                        </v-col>
                    </v-row>

                    <v-col>
                        <v-row>
                            <v-btn @click="back"                             color="blue-grey"
                            class="text-white">{{
                                t("db_connector.general.back")
                            }}</v-btn>
                            <v-spacer></v-spacer>
                            <v-btn color="success" @click="createConnection">
                                {{ t("db_connector.create.title") }}
                            </v-btn>
                        </v-row>
                    </v-col>
                </v-form>
            </v-card-text>
        </v-card>
    </v-container>
</template>
<script>
import { ref } from "vue";
import { useI18n } from 'vue-i18n'
import { call } from '@/composables/useCall'
import { errorHandler, successHandler } from '@/composables/useAlert'
import { useRouter } from 'vue-router'
export default {
    setup(props, vm) {
        const {t} = useI18n({})
        const router = useRouter()
        const valid = ref(false);
        const form = ref(null);
        const rules = ref({
            name: [(v) => v.length <= 25 || t("db_connector.create.reg_max_chars", {'msg': 25})],
            description: [(v) => v.length <= 65535 || t("db_connector.create.reg_max_chars", {'msg': 65535})],
            ip: [
                (v) => v.length <= 15 || t("db_connector.create.reg_max_chars", {'msg': 15}),
                (v) =>
                    /((25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)(\.|$)){4}/.test(
                        v
                    ) || t("db_connector.create.reg_invalid_ip"),
            ],
            port: [
                (v) => v.length <= 5 || t("db_connector.create.reg_max_chars", {'msg': 5}),
                (v) => v <= 65535 || t("db_connector.create.reg_invalid_port"),
            ],
            username: [(v) => v.length <= 25 || t("db_connector.create.reg_max_chars", {'msg': 25})],
        });

        const inputs = ref([
            {
                cols: "12",
                data: "",
                rules: "name",
                label: t("db_connector.create.db_name"),
                type: "text",
            },
            {
                cols: "12",
                data: "",
                rules: "description",
                label: t("db_connector.create.description"),
                type: "text",
            },
            {
                cols: "6",
                data: "",
                rules: "ip",
                label: t("db_connector.create.ip"),
                type: "text",
            },
            {
                cols: "6",
                data: "",
                rules: "port",
                label: t("db_connector.create.port"),
                type: "number",
            },
            {
                cols: "12",
                data: "",
                rules: "username",
                label: t("db_connector.create.db_username"),
                type: "text",
            },
            {
                cols: "12",
                data: "",
                label: t("db_connector.create.pswd"),
                show: false,
                type: "password",
            },
        ]);

        /**
         * Toggle the visibility of the password inputs
         *
         * @param index is the index of the input so the fitting prop will be migrated
         */
        const togglePwd = (index) => {
            inputs.value[index].show = !inputs.value[index].show;
        };

        /**
         *  Send Data to server to create new databaseconnection
         */
        const createConnection = () => {
            let data = {
                db_name: inputs.value[0].data,
                description: inputs.value[1].data,
                ip: inputs.value[2].data,
                port: inputs.value[3].data,
                db_user: inputs.value[4].data,
                password: inputs.value[5].data,
            };

            call({
                method: "post",
                url: "/api/tool/connector",
                data: data,
            })
            .then(() => {
                successHandler(
                    t("db_connector.create.success")
                );
                router.go(-1);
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

        return {
            // return data
            inputs,
            rules,
            valid,
            form,
            // return methods
            togglePwd,
            createConnection,
            back,
            t,
        };
    },
};
</script>
