<script setup>
/*
 * Fenêtre « Importer des OF » (spécification 003, lot 2) : choix du fichier
 * Altior et aperçu calculé par le serveur (I6, I-3). Rien n'est enregistré :
 * la confirmation arrive au lot 3.
 *
 * L'aperçu part dès le choix du fichier. Seule la réponse du dernier fichier
 * choisi est affichée. Après la réponse, le focus va au résultat, ou revient
 * au champ en cas de refus.
 */
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue';
import { previewImport } from './api.js';
import FieldError from './FieldError.vue';
import ModalDialog from './ModalDialog.vue';

const props = defineProps({
    previewUrl: { type: String, required: true },
});

const emit = defineEmits(['close', 'session-expired']);

// Même limite que le serveur (R16) : évite un envoi voué au refus.
const MAX_BYTES = 2 * 1024 * 1024;

const id = useId();
const input = ref(null);
const heading = ref(null);
const loading = ref(false);
const fileName = ref('');
const error = ref('');
const preview = ref(null);
let requestNumber = 0;

const counts = computed(() => [
    { label: 'À créer', value: preview.value.created },
    { label: 'À mettre à jour', value: preview.value.updated },
    { label: 'Inchangés', value: preview.value.unchanged },
    { label: 'Lignes ignorées', value: preview.value.ignored.length },
]);

async function refuse(message) {
    error.value = message;
    await nextTick();
    input.value?.focus();
}

// Champ vidé à l'ouverture du sélecteur : le même fichier, corrigé, peut être
// choisi de nouveau.
function onClick(event) {
    event.target.value = '';
}

async function onChange(event) {
    const file = event.target.files[0];

    if (!file) {
        return;
    }

    const current = ++requestNumber;
    fileName.value = file.name;
    error.value = '';
    preview.value = null;

    if (file.size > MAX_BYTES) {
        loading.value = false;
        await refuse('Le fichier doit peser 2 Mo au plus.');

        return;
    }

    loading.value = true;

    try {
        const response = await previewImport(props.previewUrl, file);

        if (current !== requestNumber) {
            return;
        }

        loading.value = false;
        preview.value = response;
        await nextTick();
        heading.value?.focus();
    } catch (failure) {
        if (current !== requestNumber) {
            return;
        }

        loading.value = false;

        if (failure.kind === 'session') {
            emit('session-expired');
        } else {
            await refuse(failure.errors?.file ?? failure.message);
        }
    }
}

// Fenêtre fermée pendant l'analyse : la réponse est ignorée.
onBeforeUnmount(() => {
    requestNumber++;
});
</script>

<template>
    <ModalDialog class="planning-dialog--import" title="Importer des OF" wide @close="emit('close')">
        <div class="planning-dialog__scroll">
            <label :for="`${id}-file`" class="libelle">Fichier exporté d'Altior</label>
            <p :id="`${id}-aide`" class="aide">Classeur Excel .xlsx, 2 Mo au plus. Le fichier n'est pas conservé.</p>
            <input
                :id="`${id}-file`"
                ref="input"
                type="file"
                class="champ"
                accept=".xlsx"
                autofocus
                :aria-invalid="error ? 'true' : null"
                :aria-describedby="error ? `${id}-aide ${id}-erreur` : `${id}-aide`"
                @click="onClick"
                @change="onChange"
            />
            <FieldError v-if="error" :id="`${id}-erreur`" :message="fileName ? `${fileName} : ${error}` : error" />

            <p class="planning-import__status" role="status">{{ loading ? `Analyse de ${fileName}…` : '' }}</p>

            <section v-if="preview" :aria-labelledby="`${id}-apercu`">
                <h3 :id="`${id}-apercu`" ref="heading" class="planning-import__title" tabindex="-1">
                    Aperçu de {{ fileName }}
                </h3>

                <dl class="planning-import__counts">
                    <div v-for="count in counts" :key="count.label">
                        <dt>{{ count.label }}</dt>
                        <dd>{{ count.value }}</dd>
                    </div>
                </dl>

                <p class="planning-import__note">
                    Aperçu seulement : aucun OF n'a été créé ni modifié. L'enregistrement n'est pas encore disponible.
                </p>

                <table v-if="preview.ignored.length" class="planning-import__ignored">
                    <caption>Lignes ignorées</caption>
                    <thead>
                        <tr>
                            <th scope="col">Ligne Excel</th>
                            <th scope="col">Référence</th>
                            <th scope="col">Raison</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(ignored, index) in preview.ignored" :key="index">
                            <td>{{ ignored.line }}</td>
                            <td>{{ ignored.number ?? '—' }}</td>
                            <td>{{ ignored.reason }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>

        <div class="planning-dialog__actions">
            <button type="button" class="bouton bouton-secondaire" @click="emit('close')">Fermer</button>
        </div>
    </ModalDialog>
</template>
