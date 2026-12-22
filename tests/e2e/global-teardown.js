/*
 * Fin des tests en navigateur : la session enregistrée (cookie valide du
 * compte de test) est supprimée (constat I-D6 de l'audit du lot D).
 */
import { rmSync } from 'node:fs';

export default function globalTeardown() {
    rmSync('tests/e2e/.auth/user.json', { force: true });
}
