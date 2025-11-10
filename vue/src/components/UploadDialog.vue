<script lang="ts" setup>
import { computed, ref } from 'vue';
import type { Match, Result } from '@/lib/types';
import { useAuthStore } from '@/stores/auth';
import { saveMatch } from '@/lib/api';
import { dayjs } from 'element-plus';
import lang from '@/lib/lang';
const props = defineProps<{
    visible:boolean;
}>();
const emits = defineEmits(['onClose']);

const auth = useAuthStore();
const actionsDisabled = ref(false);
const importvalue = ref('');
const matchdate = ref(dayjs().format(lang.DATEFORMATWITHOUTMINUTES));

function closeForm()
{
    emits('onClose');
}

function findNameInPlayerlist(name:string)
{
    for (const pl of validPlayers.value) {
        if (name.toLocaleLowerCase() == pl.name.toLocaleLowerCase()) {
            return pl;
        }

        // allow for accent replacements (display name vs ease-of-entry)
        let plname = ("" + pl.name.toLocaleLowerCase())
            .replace(/[áàåæä]/gi, 'a')
            .replace(/[éèəë]/gi, 'e')
            .replace(/[öóòø]/gi, 'o')
            .replace(/[ïíì]/gi, 'i')
            .replace(/[úùü]/gi, 'u');

        if (name.toLocaleLowerCase() == plname) {
            return pl;
        }
    }
    return null;
}

interface ImportResults {
    result1: Result;
    result2: Result;
}

async function submitForm()
{
    if (actionsDisabled.value) return false;
    actionsDisabled.value = true;

    // split the importvalue on line endings
    let lines=importvalue.value.split('\n');
    if (!lines) {
        alert(lang.ERROR_IMPORT_NOTEXT);
        actionsDisabled.value = false;
        return;
    }

    const values:ImportResults[] = [];
    let matchText = '';
    for (const line of lines) {
        // split on space or dash to allow 'Jan Piet 4-3'
        let fields = line.split(/[-\s]+/);
        // dashes should not be present. Filter out 'vs' to allow Piet vs Jan 4-3'
        if (Array.isArray(fields)) {
            fields = fields.filter((v) => v != 'vs' && v != '-')
        }
        console.log('fields:', fields);
        // allow empty lines
        if (fields.length == 0) {
            continue;
        }
        if(fields.length !== 4) {
            alert(lang.ERROR_IMPORT_BADFORM);
            actionsDisabled.value = false;
            return;
        }

        const p1 = findNameInPlayerlist(fields[0]);
        if (p1 === null) {
            alert(lang.ERROR_IMPORT_PLAYER);
            actionsDisabled.value = false;
            return;
        }
        const p2 = findNameInPlayerlist(fields[1]);
        if (p2 === null) {
            alert(lang.ERROR_IMPORT_PLAYER);
            actionsDisabled.value = false;
            return;
        }
        if (p1.id == p2.id) {
            alert(lang.ERROR_IMPORT_DOUBLE);
            actionsDisabled.value = false;
            return;
        }

        const v1 = parseInt(fields[2]);
        const v2 = parseInt(fields[3]);
        console.log('scores:', v1, v2);
        if (isNaN(v1) || v1 < 0 || v1 > 20) {
            alert(lang.ERROR_IMPORT_SCORE);
            actionsDisabled.value = false;
            return;
        }
        if (isNaN(v2) || v2 < 0 || v2 > 20) {
            alert(lang.ERROR_IMPORT_SCORE);
            actionsDisabled.value = false;
            return;
        }
        if (v1 == v2) {
            alert(lang.ERROR_IMPORT_NOWINNER);
            actionsDisabled.value = false;
            return;
        }

        matchText += p1.name + ' vs ' + p2.name + ': ' + v1 + ' - ' + v2 + '\r\n';
        values.push({result1: {id: 0, player_id: p1.id, score: v1}, result2: {id: 0, player_id: p2.id, score: v2}});
    }

    var dt = dayjs(matchdate.value);
    if (!dt.isValid()) {
        alert(lang.MATCH_VALID_DATE);
        actionsDisabled.value = false;
        return;
    }

    if (confirm(matchText)) {
        for (const importResults of values) {
            const match:Match = {
                id: 0,
                matchtype: auth.currentRanking,
                entered_at: matchdate.value,
                results: [importResults.result1, importResults.result2]
            }
            console.log('match', match);
            try {
                const result = await saveMatch(match, auth.token);
                if (result && result.success) {
                    // continue with the next field
                }
                else {
                    alert(lang.ERROR_IMPORT_SAVE);
                    actionsDisabled.value = false;
                    return;
                }
            }
            catch(e:any) {
                console.log(e);
                alert(lang.ERROR_IMPORT_SAVE);
                actionsDisabled.value = false;
                return;
            }
        }
        emits('onClose');
    }
    actionsDisabled.value = false;
}

const validPlayers = computed(() => {
    return auth.playersList.filter((player) => {
        if (player.groupname && auth.currentGroup == 'all') return true;
        if (player.groupname == auth.currentGroup) return true;
        return false;
    });
});


import { ElDialog, ElForm, ElFormItem, ElInput, ElButton } from 'element-plus';
</script>
<template>
    <ElDialog :model-value="props.visible" :title="lang.DIALOG_IMPORT" :close-on-click-modal="false"  :before-close="(done) => { closeForm(); done(false); }">
      <ElForm>
        <ElFormItem>
            <ElInput v-model="importvalue" type="textarea" autosize :rows="10" />
        </ElFormItem>
        <ElFormItem :label="lang.MATCHDATE">
          <ElInput v-model="matchdate"/>
        </ElFormItem>
      </ElForm>
      <template #footer>
        <span class="dialog-footer">
          <ElButton type="warning" :disabled="actionsDisabled" @click="closeForm">{{ lang.CANCEL }}</ElButton>
          <ElButton type="primary" :disabled="actionsDisabled" @click="submitForm">{{ lang.SAVE }}</ElButton>
        </span>
      </template>
    </ElDialog>
</template>