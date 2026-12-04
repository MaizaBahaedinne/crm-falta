/** Libellés et styles partagés des pages d'import CSV. */
export const importStatusLabels: Record<string, string> = {
    draft: 'À configurer',
    queued: 'En attente',
    processing: 'En cours',
    completed: 'Terminé',
    failed: 'Échec',
};

export const importStatusVariant: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    draft: 'outline',
    queued: 'secondary',
    processing: 'secondary',
    completed: 'default',
    failed: 'destructive',
};
