import { useEffect, useRef, useState, type FormEvent } from 'react';
import {
    ArrowDown, ArrowRight, Check, CheckCircle, ClipboardText, Copy, Info, MagnifyingGlass,
    MapPin, PaperPlaneTilt, Plus, ShieldCheck,
} from '@phosphor-icons/react';
import { ApiError, errorMessage, write } from './api';
import { categories, dateTime, statuses, statusName, type TrackingReport } from './complaints';
import streetscape from '../images/bukit-streetscape.webp';

const referenceExample = 'BA-84DC2-17E70-2BF05-554AC';

export function Resident() {
    const [reference, setReference] = useState('');

    return <>
        <section className="hero" aria-labelledby="hero-title">
            <div className="container hero-grid">
                <div className="hero-copy">
                    <p className="hero-label"><MapPin weight="fill" size={17} /> Portal aduan komuniti</p>
                    <h1 id="hero-title">Aduan warga<br /><span>Bukit Antarabangsa</span></h1>
                    <p className="hero-description">Laporkan jalan berlubang, lampu jalan rosak atau masalah lain di kejiranan anda. Semak perkembangan aduan di sini.</p>
                    <div className="hero-actions">
                        <a className="button yellow" href="#aduan"><Plus weight="bold" /> Buat aduan</a>
                        <a className="button white-outline" href="#semak"><MagnifyingGlass weight="bold" /> Semak status</a>
                    </div>
                </div>
                <div className="hero-picture">
                    <img src={streetscape} alt="" width="1280" height="882" fetchPriority="high" />
                </div>
            </div>
        </section>
        <div className="container workspace">
            <div className="service-grid">
                <ReportForm onReported={setReference} />
                <div className="track-column">
                    <Tracker reference={reference} setReference={setReference} />
                    <section className="guide" id="panduan" aria-labelledby="guide-heading" tabIndex={-1}>
                        <h2 id="guide-heading">Perjalanan aduan anda</h2>
                        <ol className="guide-stages">
                            {statuses.map(({ key, name, description, icon: Icon }) => <li key={key}>
                                <span className="stage-icon"><Icon size={20} weight="duotone" /></span>
                                <div><strong>{name}</strong><p>{description}</p></div>
                            </li>)}
                        </ol>
                    </section>
                </div>
            </div>
        </div>
    </>;
}

function ReportForm({ onReported }: { onReported: (reference: string) => void }) {
    const [email, setEmail] = useState('');
    const [code, setCode] = useState('');
    const [step, setStep] = useState<'email' | 'code' | 'details'>('email');
    const [pending, setPending] = useState(false);
    const [issue, setIssue] = useState('');
    const [report, setReport] = useState<TrackingReport | null>(null);
    const [copied, setCopied] = useState(false);
    const submission = useRef<string | null>(null);
    const focusedField = useRef<HTMLInputElement | HTMLSelectElement | null>(null);
    const receipt = useRef<HTMLHeadingElement>(null);

    useEffect(() => {
        if (step !== 'email') focusedField.current?.focus({ preventScroll: true });
    }, [step]);
    useEffect(() => {
        if (report) receipt.current?.focus();
    }, [report]);

    async function sendCode() {
        setPending(true);
        setIssue('');
        try {
            await write('/pengesahan/hantar', { email });
            setCode('');
            setStep('code');
            requestAnimationFrame(() => focusedField.current?.focus({ preventScroll: true }));
        } catch (error) {
            setIssue(errorMessage(error, ['email']));
        } finally {
            setPending(false);
        }
    }

    async function verifyCode(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setPending(true);
        setIssue('');
        try {
            await write('/pengesahan/sah', { code });
            setStep('details');
        } catch (error) {
            setIssue(errorMessage(error, ['code']));
        } finally {
            setPending(false);
        }
    }

    async function submitReport(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const fields = Object.fromEntries(new FormData(event.currentTarget));
        setPending(true);
        setIssue('');
        submission.current ??= crypto.randomUUID();
        try {
            setReport(await write<TrackingReport>('/aduan', { ...fields, submission_id: submission.current }));
        } catch (error) {
            setIssue(errorMessage(error, ['category', 'location', 'description']));
            if (error instanceof ApiError && error.status === 403) {
                setStep('email');
                submission.current = null;
            }
        } finally {
            setPending(false);
        }
    }

    function reset() {
        setReport(null);
        setIssue('');
        setStep('email');
        setCode('');
        setCopied(false);
        submission.current = null;
        requestAnimationFrame(() => focusedField.current?.focus({ preventScroll: true }));
    }

    return <section className="card report-card" id="aduan" aria-labelledby="report-heading" tabIndex={-1}>
        <div className="card-heading">
            <span className="card-icon gold-icon"><ClipboardText weight="duotone" size={26} /></span>
            <div><h2 id="report-heading">Buat aduan</h2><p>Beritahu kami masalah di kawasan anda.</p></div>
        </div>

        {report ? <div className="receipt">
            <span className="card-icon gold-icon"><CheckCircle weight="duotone" size={27} /></span>
            <h3 ref={receipt} tabIndex={-1}>Aduan anda telah dihantar</h3>
            <p>Simpan nombor rujukan ini untuk menyemak status aduan anda.</p>
            <div className="reference-box"><code>{report.reference}</code>
                <button className="icon-button" type="button" aria-label="Salin nombor rujukan"
                    onClick={async () => {
                        try {
                            await navigator.clipboard.writeText(report.reference);
                            setCopied(true);
                        } catch {
                            setIssue('Pilih dan salin nombor rujukan secara manual.');
                        }
                    }}>{copied ? <Check /> : <Copy />}</button>
            </div>
            {copied && <p className="success-note" role="status">Nombor rujukan disalin.</p>}
            {issue && <p className="error" role="alert">{issue}</p>}
            <div className="receipt-actions">
                <a href="#semak" className="button primary" onClick={() => onReported(report.reference)}>Semak status <ArrowDown /></a>
                <button type="button" className="text-action" onClick={reset}>Buat aduan baharu</button>
            </div>
        </div> : <>
            <div className="verification-note">
                {step === 'details' ? <CheckCircle size={20} weight="fill" /> : <ShieldCheck size={21} weight="duotone" />}
                <div>
                    <strong>{step === 'details' ? 'E-mel disahkan' : 'Sahkan e-mel anda'}</strong>
                    <p>{step === 'details' ? email : 'Kami akan menghantar kod pengesahan sebelum anda boleh membuat aduan.'}</p>
                </div>
            </div>
            {step === 'email' && <form className="form" onSubmit={(event) => { event.preventDefault(); void sendCode(); }}>
                <label className="field">Alamat e-mel
                    <input ref={(element) => { focusedField.current = element; }} type="email" value={email} onChange={(event) => setEmail(event.target.value)}
                        placeholder="nama@contoh.com" autoComplete="email" maxLength={254} required />
                </label>
                <button className="button primary form-button" disabled={pending}>
                    <PaperPlaneTilt /> {pending ? 'Menghantar kod…' : 'Hantar kod pengesahan'}
                </button>
            </form>}
            {step === 'code' && <form className="form" onSubmit={verifyCode}>
                <p className="help">Semak peti masuk <strong>{email}</strong> untuk kod enam angka. Kod sah selama 10 minit.</p>
                <label className="field">Kod pengesahan
                    <input ref={(element) => { focusedField.current = element; }} value={code} onChange={(event) => setCode(event.target.value.replace(/\D/g, ''))}
                        inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{6}" maxLength={6} placeholder="000000" required />
                </label>
                <button className="button primary form-button" disabled={pending}>
                    {pending ? 'Sila tunggu…' : 'Sahkan e-mel'} <ArrowRight />
                </button>
                <div className="verification-actions">
                    <button type="button" className="text-action" disabled={pending} onClick={() => { setIssue(''); setStep('email'); }}>Tukar e-mel</button>
                    <button type="button" className="text-action" disabled={pending} onClick={sendCode}>Hantar semula kod</button>
                </div>
            </form>}
            {step === 'details' && <form className="form" onSubmit={submitReport}>
                <label className="field">Kategori aduan
                    <select ref={(element) => { focusedField.current = element; }} name="category" defaultValue="" required>
                        <option value="" disabled>Pilih kategori</option>
                        {Object.entries(categories).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                    </select>
                </label>
                <label className="field">Lokasi kejadian
                    <input name="location" placeholder="Contoh: hadapan taman permainan" maxLength={200} required />
                </label>
                <label className="field">Keterangan
                    <textarea name="description" rows={4} placeholder="Terangkan apa yang berlaku supaya petugas boleh menyemaknya." minLength={10} maxLength={2000} required />
                </label>
                <button className="button primary form-button" disabled={pending}>
                    <PaperPlaneTilt /> {pending ? 'Menghantar aduan…' : 'Hantar aduan'}
                </button>
            </form>}
            {issue && <p className="error" role="alert">{issue}</p>}
        </>}
    </section>;
}

function Tracker({ reference, setReference }: { reference: string; setReference: (value: string) => void }) {
    const [report, setReport] = useState<TrackingReport | null>(null);
    const [pending, setPending] = useState(false);
    const [issue, setIssue] = useState('');
    const outcome = useRef<HTMLHeadingElement>(null);
    useEffect(() => {
        setReport(null);
        setIssue('');
    }, [reference]);
    useEffect(() => { if (report) outcome.current?.focus(); }, [report]);

    async function track(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setPending(true);
        setReport(null);
        setIssue('');
        try {
            setReport(await write<TrackingReport>('/semak', { reference }));
        } catch (error) {
            setIssue(errorMessage(error, ['reference']));
        } finally {
            setPending(false);
        }
    }

    return <section className="card track-card" id="semak" aria-labelledby="track-heading" tabIndex={-1}>
        <div className="card-heading">
            <span className="card-icon blue-icon"><MagnifyingGlass weight="duotone" size={26} /></span>
            <div><h2 id="track-heading">Semak status</h2><p>Gunakan nombor rujukan yang anda terima.</p></div>
        </div>
        <form className="form" onSubmit={track}>
            <label className="field">Nombor rujukan
                <input className="reference-input" spellCheck={false} autoCapitalize="characters" autoComplete="off"
                    placeholder={referenceExample} value={reference} maxLength={60} onChange={(event) => setReference(event.target.value)} required disabled={pending} />
            </label>
            <button className="button primary form-button" disabled={pending}><MagnifyingGlass weight="bold" /> {pending ? 'Menyemak…' : 'Semak aduan'}</button>
        </form>
        {issue && <p className="error" role="alert">{issue}</p>}
        {report ? <div className="tracking-result">
            <div className="result-heading">
                <h3 ref={outcome} tabIndex={-1}>{categories[report.category]}</h3>
                <span className={'status status-' + report.status}>{statusName(report.status)}</span>
            </div>
            <code>{report.reference}</code>
            <ol className="guide-stages result-stages">
                {statuses.map(({ key, name, icon: Icon }) => {
                    const update = report.updates.find(({ status }) => status === key);
                    return <li key={key} className={update ? 'complete' : 'waiting'} aria-current={report.status === key ? 'step' : undefined}>
                        <span className="stage-icon"><Icon size={20} weight="duotone" /></span>
                        <div><strong>{name}</strong>
                            <p>{update ? <time dateTime={update.created_at}>{dateTime(update.created_at)}</time> : 'Belum dikemas kini'}</p>
                        </div>
                    </li>;
                })}
            </ol>
        </div> : !issue && <p className="tracking-tip"><Info size={18} /> Simpan nombor rujukan selepas menghantar aduan.</p>}
    </section>;
}
