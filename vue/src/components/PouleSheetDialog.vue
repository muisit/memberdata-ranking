<script lang="ts" setup>
import { computed, ref } from 'vue';
import type { Player } from '@/lib/types';
import type { Match } from '@/lib/types';
import { useAuthStore } from '@/stores/auth';
import { saveMatch } from '@/lib/api';
import { dayjs } from 'element-plus';
import lang from '@/lib/lang';
import { MAX_POULE_SIZE, pouleOrder } from '@/lib/poule_order';
import { ElDialog, ElForm, ElFormItem, ElInput, ElButton, ElAutocomplete } from 'element-plus';

const props = defineProps<{
    visible:boolean;
}>();
const emits = defineEmits(['onClose']);

const auth = useAuthStore();
const actionsDisabled = ref(false);

// the participants of the poule, in the order they were added to the sheet;
// the sheet position of a participant is index + 1
const participants = ref<Array<Player>>([]);

// scoreGrid[i][j] is the score entered by the player at sheet position i+1
// against the player at sheet position j+1
const scoreGrid = ref<Array<Array<string>>>([]);

const matchdate = ref(dayjs().format(lang.DATEFORMATWITHOUTMINUTES));
const pickedName = ref('');

function closeForm()
{
    emits('onClose');
}

const validPlayers = computed(() => {
    return auth.playersList.filter((player) => {
        if (player.groupname && auth.currentGroup == 'all') return true;
        if (player.groupname == auth.currentGroup) return true;
        return false;
    }).sort((a:Player, b:Player) => {
        if (a.name == b.name) return a.id > b.id ? 1 : -1;
        return a.name > b.name ? 1 : -1;
    });
});

const availablePlayers = computed(() => {
    return validPlayers.value.filter((p:Player) => !participants.value.some((pl) => pl.id == p.id));
});

function addParticipant(player:Player)
{
    if (participants.value.length >= MAX_POULE_SIZE) {
        alert(lang.POULE_FULL);
        return;
    }
    if (participants.value.some((pl) => pl.id == player.id)) {
        return;
    }
    participants.value.push(player);
    // grow the score grid with an empty row and column
    scoreGrid.value.forEach((row) => row.push(''));
    scoreGrid.value.push(new Array(participants.value.length).fill(''));
    pickedName.value = '';
}

function addParticipantByName()
{
    const name = pickedName.value;
    if (!name) return;
    let found = availablePlayers.value.filter((p:Player) => p.name.toLowerCase() == name.toLowerCase());
    if (found.length === 0) {
        // fall back to a prefix match, like the autocomplete suggestions
        found = availablePlayers.value.filter((p:Player) => p.name.toLowerCase().indexOf(name.toLowerCase()) === 0);
    }
    if (found.length === 0) {
        alert(lang.ERROR_IMPORT_PLAYER);
        return;
    }
    addParticipant(found[0]);
}

function querySearch(queryString: string, cb: any) {
    queryString = queryString.toLocaleLowerCase();
    const results = availablePlayers.value.filter((p:Player) => p.name.toLowerCase().indexOf(queryString) === 0);
    cb(results.map((p) => { return {value: p.name, link: p} }));
}

function processSheet()
{
    if (actionsDisabled.value) return false;
    actionsDisabled.value = true;

    const size = participants.value.length;
    if (size < 2) {
        alert(lang.POULE_MINIMUM);
        actionsDisabled.value = false;
        return false;
    }

    var dt = dayjs(matchdate.value);
    if (!dt.isValid()) {
        alert(lang.MATCH_VALID_DATE);
        actionsDisabled.value = false;
        return false;
    }

    processMatches();
    return true;
}

// submit the matches one by one, in the hardcoded standard poule order, so
// the matches are entered in the correct order in the database. Matches
// for which both score fields are empty are skipped; a match with exactly
// one filled field makes the sheet invalid and aborts the processing.
async function processMatches()
{
    const size = participants.value.length;
    for (const [a, b] of pouleOrder(size)) {
        const i = a - 1, j = b - 1;
        const v1 = scoreGrid.value[i][j];
        const v2 = scoreGrid.value[j][i];
        const s1 = v1 === '' || v1 === null || v1 === undefined ? null : parseInt(v1);
        const s2 = v2 === '' || v2 === null || v2 === undefined ? null : parseInt(v2);
        if (s1 === null && s2 === null) continue;
        if (s1 === null || s2 === null || isNaN(s1) || isNaN(s2) || s1 < 0 || s2 < 0) {
            alert(lang.POULE_INVALID);
            actionsDisabled.value = false;
            return;
        }
        const match:Match = {
            id: 0,
            matchtype: auth.currentRanking,
            entered_at: matchdate.value,
            results: [
                { id: 0, player_id: participants.value[i].id, score: s1 },
                { id: 0, player_id: participants.value[j].id, score: s2 }
            ]
        };
        try {
            const result = await saveMatch(match, auth.token);
            if (result && result.success) {
                continue;
            }
            alert(lang.ERROR_IMPORT_SAVE);
            actionsDisabled.value = false;
            return;
        }
        catch(e:any) {
            console.log(e);
            alert(lang.ERROR_IMPORT_SAVE);
            actionsDisabled.value = false;
            return;
        }
    }
    emits('onClose');
    actionsDisabled.value = false;
}
</script>

<template>
    <ElDialog :model-value="props.visible" :title="lang.DIALOG_POULE" :close-on-click-modal="false"  :before-close="(done) => { closeForm(); done(false); }">
      <ElForm>
        <ElFormItem>
            <ElAutocomplete
                v-model="pickedName"
                :fetch-suggestions="querySearch"
                :trigger-on-focus="false"
                :debounce="0"
                clearable
                :placeholder="lang.PICKPLAYER"
                @select="(p) => addParticipant(p.link as Player)"
                @keyup.enter="addParticipantByName"
            />
        </ElFormItem>
        <ElFormItem>
            <table class="poule-sheet">
                <thead>
                    <tr>
                        <th></th>
                        <th v-for="(player, index) in participants" :key="player.id">{{ index + 1 }}. {{ player.name }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, i) in scoreGrid" :key="i">
                        <th>{{ i + 1 }}. {{ participants[i].name }}</th>
                        <td v-for="(value, j) in row" :key="j">
                            <ElInput v-if="i !== j" v-model="row[j]" size="small" />
                            <ElInput v-else model-value="" size="small" disabled />
                        </td>
                    </tr>
                </tbody>
            </table>
        </ElFormItem>
        <ElFormItem :label="lang.MATCHDATE">
          <ElInput v-model="matchdate"/>
        </ElFormItem>
      </ElForm>
      <template #footer>
        <span class="dialog-footer">
          <ElButton type="warning" :disabled="actionsDisabled" @click="closeForm">{{ lang.CANCEL }}</ElButton>
          <ElButton type="primary" :disabled="actionsDisabled" @click="processSheet">{{ lang.POULE_PROCESS }}</ElButton>
        </span>
      </template>
    </ElDialog>
</template>
