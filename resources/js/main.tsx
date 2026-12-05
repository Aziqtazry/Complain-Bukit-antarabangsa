import { createRoot } from 'react-dom/client';
import { ArrowRight, Mountains, Plus } from '@phosphor-icons/react';
import { Resident } from './Resident';
import { Staff } from './Staff';
import '../css/app.css';

function App() {
    const staffPage = window.location.pathname.replace(/\/$/, '') === '/petugas';

    return <>
        <a className="skip-link" href="#kandungan">Langkau ke kandungan</a>
        <header className="site-header">
            <div className="container header-inner">
                <a className="brand" href="/" aria-label="Portal Aduan Bukit Antarabangsa, laman utama">
                    <span className="brand-mark"><Mountains size={26} weight="fill" /></span>
                    <span><strong>Bukit Antarabangsa</strong><small>Portal Aduan Warga</small></span>
                </a>
                {!staffPage && <nav className="main-nav" aria-label="Navigasi utama">
                    <a href="/" aria-current="page">Laman utama</a><a href="#semak">Semak status</a><a href="#panduan">Panduan</a>
                </nav>}
                {staffPage
                    ? <a className="button secondary header-cta" href="/">Laman utama</a>
                    : <a className="button primary header-cta" href="#aduan"><Plus weight="bold" /> Buat aduan</a>}
            </div>
        </header>
        <main id="kandungan" tabIndex={-1}>{staffPage ? <Staff /> : <Resident />}</main>
        <footer className="site-footer">
            <div className="container footer-inner">
                <span>Portal Aduan Warga Bukit Antarabangsa</span>
                {!staffPage && <a href="/petugas">Log masuk petugas <ArrowRight size={15} /></a>}
            </div>
        </footer>
    </>;
}

createRoot(document.getElementById('root')!).render(<App />);
