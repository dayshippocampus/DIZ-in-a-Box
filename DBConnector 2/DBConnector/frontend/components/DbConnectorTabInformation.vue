<template>
    <v-container v-if="connection.db_name">
        <v-form ref="form" v-model="valid" lazy-validation>
            <v-row>
                <v-col v-for="(input, i) in inputs" :key="i" :cols="input.cols">
                    <v-text-field
                        v-model="connection[`${input.data}`]"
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
        </v-form>
    </v-container>
</template>
<script>
import { ref } from "vue";
import { useI18n } from 'vue-i18n'
export default {
    props: {
        connection: {},
    },
    setup(props, vm) {
        const {t} = useI18n({})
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
                data: "db_name",
                rules: "name",
                label: t("db_connector.create.db_name"),
                type: "text",
            },
            {
                cols: "12",
                data: "description",
                rules: "description",
                label: t("db_connector.create.description"),
                type: "text",
            },
            {
                cols: "6",
                data: "ip",
                rules: "ip",
                label: t("db_connector.create.ip"),
                type: "text",
            },
            {
                cols: "6",
                data: "port",
                rules: "port",
                label: t("db_connector.create.port"),
                type: "number",
            },
            {
                cols: "12",
                data: "db_user",
                rules: "username",
                label: t("db_connector.create.db_username"),
                type: "text",
            },
            {
                cols: "12",
                data: "newPassword",
                label: t("db_connector.edit.new_pswd"),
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

        return {
            // return data
            valid,
            form,
            inputs,
            rules,
            // return methods
            togglePwd,
        };
    },
};
</script>
