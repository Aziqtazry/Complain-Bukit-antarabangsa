import { useEffect, useState, type FormEvent } from 'react';
import { ArrowRight, ClipboardText, LockKey, SignOut } from '@phosphor-icons/react';
import { ApiError, errorMessage, getSession, read, setSession, write } from './api';
import { categories, dateTime, statuses, statusName, type StaffReport, type Status } from './complaints';

type Session = Awaited<ReturnType<typeof getSession>>;
type ComplaintPage = { data: StaffReport[]; has_more: boolean };

export function Staff() {
    const [staff, setStaff] = useState<Session['staff']>(null);
    const [ready, setReady] = useState(false);
    const [pending, setPending] = useState(false);
    const [issue, setIssue] = useState('');

    useEffect(() => {
        getSession().then((session) => setStaff(session.staff))
            .catch((error) => setIssue(errorMessage(error))).finally(() => setReady(true));
    }, []);

    async function sendForm(event: FormEvent<HTMLFormElement>, path: string, fields: string[]) {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(event.currentTarget));
        setIssue('');
        setPending(true);
        try {
            const session = await write<Session>(path, values);
            setSession(session);
            setStaff(session.staff);
        } catch (error) {
            setIssue(errorMessage(error, fields));
        } finally {
            setPending(false);
        }
    }

    async function logout() {
        setPending(true);
        setIssue('');
        try {
            const session = await write<Session>('/petugas/log-keluar', {});
            setSession(session);
            setStaff(null);
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) {
                setStaff(null);
            } else {
                setIssue(errorMessage(error));
            }
        } finally {
            setPending(false);
        }
    }

    const error = issue && <p className="error" role="alert">{issue}</p>;

    if (!ready) return <div className="container staff-wrap"><p role="status">Memuatkan halaman petugas…</p></div>;

    if (!staff) return <div className="container staff-wrap">
        <section className="card staff-login">
            <div className="card-heading"><span className="card-icon gold-icon"><LockKey size={26} weight="duotone" /></span>
                <div><h1>Log masuk petugas</h1><p>Semak laporan dan kemas kini status aduan.</p></div>
            </div>
            <form className="form" onSubmit={(event) => sendForm(event, '/petugas/log-masuk', ['email', 'password'])}>
                <label className="field">Alamat e-mel <input type="email" name="email" autoComplete="username" required maxLength={254} /></label>
                <label className="field">Kata laluan <input type="password" name="password" autoComplete="current-password" required maxLength={72} /></label>
                <button className="button primary form-button" disabled={pending}>{pending ? 'Sila tunggu…' : 'Log masuk'} <ArrowRight /></button>
            </form>
            {error}
        </section>
    </div>;

    if (staff.must_change_password) return <div className="container staff-wrap">
        <section className="card staff-login">
            <div className="card-heading"><span className="card-icon gold-icon"><LockKey size={26} weight="duotone" /></span>
                <div><h1>Tukar kata laluan sementara</h1><p>Tetapkan kata laluan baharu untuk membuka senarai aduan.</p></div>
            </div>
            <form className="form" onSubmit={(event) => sendForm(event, '/petugas/kata-laluan', ['current_password', 'password'])}>
                <label className="field">Kata laluan semasa <input type="password" name="current_password" autoComplete="current-password" required maxLength={72} /></label>
                <label className="field">Kata laluan baharu <input type="password" name="password" autoComplete="new-password" minLength={12} maxLength={72} required /></label>
                <label className="field">Ulang kata laluan baharu <input type="password" name="password_confirmation" autoComplete="new-password" minLength={12} maxLength={72} required /></label>
                <div className="staff-actions">
                    <button className="button primary" disabled={pending}>Simpan kata laluan</button>
                    <button type="button" className="text-action" disabled={pending} onClick={logout}>Log keluar</button>
                </div>
            </form>
            {error}
        </section>
    </div>;

    return <div className="container staff-wrap">
        <div className="staff-toolbar">
            <div><h1>Senarai aduan</h1><p>Sesi petugas untuk {staff.name}</p></div>
            <button className="button secondary" onClick={logout} disabled={pending}><SignOut /> Log keluar</button>
        </div>
        {error}
        <Queue onExpired={() => setStaff(null)} />
    </div>;
}

function Queue({ onExpired }: { onExpired: () => void }) {
    const [filter, setFilter] = useState<Status | ''>('');
    const [page, setPage] = useState(1);
    const [refresh, setRefresh] = useState(0);
    const [result, setResult] = useState<ComplaintPage | null>(null);
    const [issue, setIssue] = useState('');
    const [loading, setLoading] = useState(true);
    const [updating, setUpdating] = useState<number | null>(null);
    const [notice, setNotice] = useState('');

    useEffect(() => {
        let ignore = false;
        const query = new URLSearchParams({ status: filter, page: String(page) });
        setLoading(true);
        setIssue('');
        read<ComplaintPage>('/petugas/aduan?' + query)
            .then((data) => { if (!ignore) setResult(data); })
            .catch((error) => {
                if (ignore) return;
                if (error instanceof ApiError && error.status === 401) onExpired();
                else setIssue(errorMessage(error, ['status', 'page']));
            }).finally(() => { if (!ignore) setLoading(false); });
        return () => { ignore = true; };
    }, [filter, page, refresh, onExpired]);

    async function update(report: StaffReport, status: Status) {
        setUpdating(report.id);
        setIssue('');
        setNotice('');
        try {
            await write('/petugas/aduan/' + report.id + '/status', { status }, 'PATCH');
            setNotice('Status ' + report.reference + ' telah dikemas kini.');
            setRefresh((value) => value + 1);
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) onExpired();
            else setIssue(errorMessage(error, ['status']));
        } finally {
            setUpdating(null);
        }
    }

    return <section aria-labelledby="queue-title">
        <div className="queue-filter">
            <h2 id="queue-title"><ClipboardText weight="duotone" /> Aduan penduduk</h2>
            <label className="field">Tapis mengikut status
                <select value={filter} onChange={(event) => { setFilter(event.target.value as Status | ''); setPage(1); }}>
                    <option value="">Semua status</option>
                    {statuses.map(({ key, name }) => <option key={key} value={key}>{name}</option>)}
                </select>
            </label>
        </div>
        {issue && <p className="error" role="alert">{issue} <button className="text-action" onClick={() => setRefresh((value) => value + 1)}>Cuba lagi</button></p>}
        {notice && <p className="success-note" role="status">{notice}</p>}
        {loading ? <p role="status">Memuatkan aduan…</p> : <>
            {result?.data.length === 0 && <p className="card empty">Tiada aduan untuk status ini.</p>}
            <div className="report-list">
                {result?.data.map((report) => {
                    const next = statuses[statuses.findIndex(({ key }) => key === report.status) + 1];
                    return <article className="card staff-report" key={report.id}>
                        <div className="result-heading"><h3>{categories[report.category]}</h3><span className={'status status-' + report.status}>{statusName(report.status)}</span></div>
                        <p className="report-meta"><code>{report.reference}</code><time dateTime={report.created_at}>{dateTime(report.created_at)}</time></p>
                        <p><strong>Lokasi</strong> {report.location}</p>
                        <p className="report-description">{report.description}</p>
                        {next && <button className="button primary" disabled={updating !== null} onClick={() => update(report, next.key)}>
                            {updating === report.id ? 'Mengemas kini…' : next.key === 'verified' ? 'Sahkan aduan' : 'Rekod tindakan'} <ArrowRight />
                        </button>}
                    </article>;
                })}
            </div>
            {(page > 1 || result?.has_more) && <nav className="pagination" aria-label="Halaman aduan">
                <button className="button secondary" disabled={page === 1} onClick={() => setPage(page - 1)}>Sebelum</button>
                <span>Halaman {page}</span>
                <button className="button secondary" disabled={!result?.has_more} onClick={() => setPage(page + 1)}>Seterusnya</button>
            </nav>}
        </>}
    </section>;
}
