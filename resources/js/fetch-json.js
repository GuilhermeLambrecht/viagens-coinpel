const TIMEOUT = 10000;

/**
 * Busca dados no servidor sem sair da página. Sem conexão ou sem resposta em 10 segundos, o status volta 0.
 */
export default async (url) => {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(TIMEOUT) });

        return { status: response.status, data: response.ok ? await response.json() : null };
    } catch {
        return { status: 0, data: null };
    }
};
