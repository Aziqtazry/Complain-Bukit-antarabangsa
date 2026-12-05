type Session = {
    token: string;
    staff: { name: string; must_change_password: boolean } | null;
};

export class ApiError extends Error {
    constructor(public status: number, message: string, public fields: Record<string, string[]> = {}) {
        super(message);
    }
}

let session: Promise<Session> | undefined;

async function send<T>(path: string, options: RequestInit = {}): Promise<T> {
    const response = await fetch('/api' + path, {
        ...options,
        cache: 'no-store',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...options.headers,
        },
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        const message = response.status === 429
            ? 'Terlalu banyak percubaan. Sila cuba lagi kemudian.'
            : response.status === 401
                ? 'Sila log masuk sebagai petugas.'
            : response.status >= 500
                ? (response.status === 503 ? data?.message : undefined)
                : data?.message;
        throw new ApiError(response.status, message || 'Perkhidmatan tidak dapat dihubungi. Sila cuba lagi.', data?.errors);
    }
    return data as T;
}

export function getSession() {
    session ??= send<Session>('/session').catch((error) => {
        session = undefined;
        throw error;
    });
    return session;
}

export function setSession(result: Session) {
    session = Promise.resolve(result);
}

export function read<T>(path: string) {
    return send<T>(path);
}

export async function write<T>(path: string, body: object, method = 'POST', retry = true): Promise<T> {
    try {
        const { token } = await getSession();
        return await send<T>(path, { method, body: JSON.stringify(body), headers: { 'X-CSRF-TOKEN': token } });
    } catch (error) {
        if (retry && error instanceof ApiError && error.status === 419) {
            session = undefined;
            return write<T>(path, body, method, false);
        }
        throw error;
    }
}

export function errorMessage(error: unknown, fields: string[] = []): string {
    if (error instanceof ApiError) {
        for (const field of fields) {
            if (error.fields[field]?.[0]) return error.fields[field][0];
        }
        return error.message;
    }
    return 'Sambungan terganggu. Sila cuba lagi.';
}
