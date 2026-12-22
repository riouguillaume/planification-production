<script setup>
/*
 * Fenêtre « Importer des OF » (spécification 003) : choix du fichier Altior,
 * aperçu calculé par le serveur (I6, I-3), puis confirmation. Rien n'est
 * enregistré avant elle.
 *
 * La confirmation renvoie le même fichier, gardé en mémoire, et l'empreinte
 * de l'aperçu (R14, R15). Si un OF a changé entre-temps, le serveur n'écrit
 * rien et répond par un nouvel aperçu, affiché à la place du premier.
 *
 * L'aperçu part dès le choix du fichier. Seule la réponse du dernier fichier
 * choisi est affichée. Après la réponse, le focus va au résultat, ou revient
 * au champ en cas de refus.
 */
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue';
import { importOrders, previewImport } from './api.js';
import FieldError from './FieldError.vue';
import ModalDialog from './ModalDialog.vue';

const props = defineProps({
    previewUrl: { type: String, required: true },
    importUrl: { type: String, required: true },
});

const emit = defineEmits(['close', 'imported', 'session-expired']);

// Même limite que le serveur (R16) : évite un envoi voué au refus.
const MAX_BYTES = 2 * 1024 * 1024;

const id = useId();
const input = ref(null);
const heading = ref(null);
const confirmButton = ref(null);
const loading = ref(false);
const importing = ref(false);
const fileName = ref('');
const error = ref('');
const preview = ref(null);
// Avertissement au-dessus d'un aperçu refait (R14).
const notice = ref('');
let requestNumber = 0;
let copy = null;

const counts = computed(() => [
    { label: 'À créer', value: preview.value.created },
    { label: 'À mettre à jour', value: preview.value.updated },
    { label: 'Inchangés', value: preview.value.unchanged },
    { label: 'Lignes ignorées', value: preview.value.ignored.length },
]);

const hasChanges = computed(() => preview.value.created + preview.value.updated > 0);

async function refuse(message) {
    preview.value = null;
    error.value = message;
    await nextTick();
    input.value?.focus();
}

// Champ vidé à l'ouverture du sélecteur : le même fichier, corrigé, peut être
// choisi de nouveau.
function onClick(event) {
    event.target.value = '';
}

async function showPreview(response) {
    preview.value = response;
    await nextTick();
    heading.value?.focus();
}

async function onChange(event) {
    const file = event.target.files[0];

    if (!file) {
        return;
    }

    const current = ++requestNumber;
    fileName.value = file.name;
    error.value = '';
    notice.value = '';
    preview.value = null;

    if (file.size > MAX_BYTES) {
        loading.value = false;
        await refuse('Le fichier doit peser 2 Mo au plus.');

        return;
    }

    loading.value = true;

    try {
        // Copie en mémoire : le fichier confirmé est celui de l'aperçu, même s'il change sur le disque.
        const content = new File([await file.arrayBuffer()], file.name);

        // Un autre fichier a été choisi pendant la lecture de celui-ci.
        if (current !== requestNumber) {
            return;
        }

        copy = content;
        const response = await previewImport(props.previewUrl, content);

        if (current !== requestNumber) {
            return;
        }

        loading.value = false;
        await showPreview(response);
    } catch (failure) {
        if (current !== requestNumber) {
            return;
        }

        loading.value = false;

        if (failure.kind === 'session') {
            emit('session-expired');
        } else {
            await refuse(messageOf(failure));
        }
    }
}

function messageOf(failure) {
    return failure.kind ? (failure.errors?.file ?? failure.message) : "Le fichier n'a pas pu être lu.";
}

async function confirm() {
    if (importing.value) {
        return;
    }

    importing.value = true;
    notice.value = '';

    try {
        const result = await importOrders(props.importUrl, copy, preview.value.fingerprint);
        importing.value = false;
        emit('imported', result);
    } catch (failure) {
        importing.value = false;

        if (failure.kind === 'session') {
            emit('session-expired');
        } else if (failure.kind === 'import_changed') {
            notice.value = failure.message;
            await showPreview(failure.preview);
        } else if (failure.kind === 'network' || failure.kind === 'server') {
            // Réponse perdue, ou erreur d'un relais : l'import a pu aboutir. Un nouvel aperçu le dira.
            await refuse("Le serveur n'a pas confirmé l'import : il a peut-être été enregistré. Choisissez de nouveau le fichier pour le vérifier.");
        } else if (failure.kind === 'throttled') {
            // Rien d'enregistré : l'aperçu reste valable.
            notice.value = failure.message;
            await nextTick();
            confirmButton.value?.focus();
        } else {
            await refuse(messageOf(failure));
        }
    }
}

// Fenêtre fermée pendant l'analyse : la réponse est ignorée.
onBeforeUnmount(() => {
    requestNumber++;
});
</script>

<template>
    <ModalDialog class="planning-dialog--import" title="Importer des OF" wide :busy="importing" @close="emit('close')">
        <div class="planning-dialog__scroll">
            <label :for="`${id}-file`" class="libelle">Fichier exporté d'Altior</label>
            <p :id="`${id}-aide`" class="aide">Classeur Excel .xlsx, 2 Mo au plus. Le fichier n'est pas conservé.</p>
            <input
                :id="`${id}-file`"
                ref="input"
                type="file"
                class="champ"
                accept=".xlsx"
                :disabled="importing"
                autofocus
                :aria-invalid="error ? 'true' : null"
                :aria-describedby="error ? `${id}-aide ${id}-erreur` : `${id}-aide`"
                @click="onClick"
                @change="onChange"
            />
            <FieldError v-if="error" :id="`${id}-erreur`" :message="fileName ? `${fileName} : ${error}` : error" />

            <p class="planning-import__status" role="status">{{ loading ? `Analyse de ${fileName}…` : '' }}</p>

            <div v-if="notice" class="planning-dialog__alert" role="alert">{{ notice }}</div>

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
                    <template v-if="hasChanges">
                        Rien n'est encore enregistré. Les valeurs du fichier remplaceront celles des OF à mettre à
                        jour ; un import ne peut pas être annulé.
                    </template>
                    <template v-else>Rien à importer : aucun OF à créer ni à mettre à jour.</template>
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
            <button type="button" class="bouton bouton-secondaire" :disabled="importing" @click="emit('close')">
                {{ preview && hasChanges ? 'Annuler' : 'Fermer' }}
            </button>
            <button
                v-if="preview && hasChanges"
                ref="confirmButton"
                type="button"
                class="bouton bouton-principal"
                :disabled="importing"
                @click="confirm"
            >
                {{ importing ? 'Import en cours…' : "Confirmer l'import" }}
            </button>
        </div>
    </ModalDialog>
</template>
