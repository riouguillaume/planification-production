// Assemble les informations affichées dans la fenêtre de détail.
export function construireDetail(donnees, doubles, operationId) {
    const operation = donnees.operations.find((o) => o.id === operationId);
    if (!operation) return null;
    const enDouble = doubles.get(operation.id) ?? new Set();
    return {
        operation,
        of: donnees.ofs.find((o) => o.id === operation.ofId),
        type: donnees.types.find((t) => t.id === operation.typeId),
        ressources: operation.ressources.map((id) => {
            const r = donnees.ressources.find((x) => x.id === id);
            return { ...r, double: enDouble.has(id) };
        }),
    };
}
