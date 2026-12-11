<template>
  <v-container class="blue-grey lighten-5">
    <v-autocomplete
      class="mt-2"
      v-model="selected_user.items"
      multiple
      chips
      :items="users"
      :label="t('db_connector.edit.select_user')"
      @update:model-value="selectRights(right.id)"
      item-title="name"
      item-value="id"
      return-object
      variant="underlined"
    />
  </v-container>
</template>

<script>
import { onMounted, reactive, ref, inject } from "vue";
import { useI18n } from 'vue-i18n'
import { call } from '@/composables/useCall'
import { errorHandler } from '@/composables/useAlert'
import { useRoute } from 'vue-router'
export default {
    props: {
        right: Object,
        users: Array,
    },
    setup(props, vm) {
        const {t} = useI18n({})
        const route = useRoute()
        const selected_user = reactive({ items: [] });
        const sending = ref(false);
        const emitter = inject('emitter');


        const selectRights = (right_id) => {
            emitter.emit('db_connector_right_updated', [selected_user.items, right_id])
        }

        /**
         * Get the users that hold the selected right
         */
        const getRightHolder = () => {
            call({
                method: "get",
                url: `/api/tool/connector/${route.params.id}/right/${props.right.id}`,
            })
            .then((response) => {
                selected_user.items = response.data.rightHolders;
            })
            .catch((error) => {
                errorHandler(error);
            });
        };

        onMounted(() => {
            getRightHolder();
        });

        return {
            // return data
            selected_user,
            sending,
            // return methods
            selectRights,
            t,
        };
    },
};
</script>

