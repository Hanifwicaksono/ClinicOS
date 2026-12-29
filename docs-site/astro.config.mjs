// @ts-check
import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

const group = (label, directory) => ({ label, items: [{ autogenerate: { directory } }] });

export default defineConfig({
	site: 'https://docs.clinicos.my.id',
	integrations: [
		starlight({
			title: 'ClinicOS Docs',
			description: 'Panduan, FAQ, troubleshooting, dan dokumen legal ClinicOS.',
			logo: { src: './src/assets/logo.png', alt: 'ClinicOS' },
			favicon: '/favicon.png',
			defaultLocale: 'root',
			locales: { root: { label: 'Bahasa Indonesia', lang: 'id' } },
			customCss: ['./src/styles/clinicos.css'],
			lastUpdated: true,
			sidebar: [
				{ label: 'Mulai', items: [{ label: 'Pengenalan', link: '/' }, { autogenerate: { directory: 'mulai' } }] },
				group('Owner & admin klinik', 'owner'),
				group('PC cabang (mode offline)', 'pc-cabang'),
				group('Resepsionis', 'resepsionis'),
				group('Dokter', 'dokter'),
				group('Pasien', 'pasien'),
				group('FAQ', 'faq'),
				group('Troubleshooting', 'troubleshooting'),
				group('Legal', 'legal'),
			],
		}),
	],
});
