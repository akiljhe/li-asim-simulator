--
-- PostgreSQL database dump
--

\restrict QSKy8TjXyXKbGfTsGHGaOJV7DS0X6oDYwAfy39IbIuKwHtzaaEx5OvvtdyO8UIv

-- Dumped from database version 18.6 (Homebrew)
-- Dumped by pg_dump version 18.6 (Homebrew)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: status_permohonan; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.status_permohonan AS ENUM (
    'DRAFT',
    'DIAJUKAN',
    'PEMERIKSAAN_DOKUMEN',
    'DIKEMBALIKAN',
    'MENUNGGU_L1',
    'MENUNGGU_L2',
    'DISETUJUI',
    'DITOLAK',
    'KEDALUWARSA'
);


--
-- Name: fn_tolak_hapus_permohonan(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_tolak_hapus_permohonan() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    RAISE EXCEPTION 'Operasi DELETE pada tabel permohonan ditolak: data permohonan tidak dapat dihapus (BR-03)';
END;
$$;


--
-- Name: fn_tolak_ubah_hapus_append_only(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_tolak_ubah_hapus_append_only() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    RAISE EXCEPTION 'Operasi % pada tabel % ditolak: tabel bersifat append-only', TG_OP, TG_TABLE_NAME;
END;
$$;


--
-- Name: fn_tolak_ubah_hapus_audit(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_tolak_ubah_hapus_audit() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    RAISE EXCEPTION 'Operasi % pada tabel % ditolak: tabel bersifat append-only (FR-06.3)', TG_OP, TG_TABLE_NAME;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: audit_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_log (
    id bigint NOT NULL,
    user_id bigint,
    peran character varying(30),
    aksi character varying(40) NOT NULL,
    objek character varying(50),
    objek_id bigint,
    hasil character varying(10) NOT NULL,
    ip character varying(45),
    waktu timestamp with time zone DEFAULT now() NOT NULL,
    hash_sebelumnya character(64) NOT NULL,
    hash character(64) NOT NULL,
    CONSTRAINT audit_log_hasil_check CHECK (((hasil)::text = ANY ((ARRAY['BERHASIL'::character varying, 'GAGAL'::character varying])::text[])))
);


--
-- Name: audit_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_log_id_seq OWNED BY public.audit_log.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: checklist_item; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.checklist_item (
    id bigint NOT NULL,
    permohonan_id bigint NOT NULL,
    nama_item character varying(100) NOT NULL,
    lengkap boolean,
    catatan text,
    diperiksa_oleh bigint,
    diperiksa_pada timestamp with time zone
);


--
-- Name: checklist_item_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.checklist_item_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: checklist_item_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.checklist_item_id_seq OWNED BY public.checklist_item.id;


--
-- Name: dokumen; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dokumen (
    id bigint NOT NULL,
    permohonan_id bigint NOT NULL,
    nama_berkas character varying(150) NOT NULL,
    tipe character varying(10) NOT NULL,
    ukuran integer NOT NULL,
    path character varying(255) NOT NULL,
    diunggah_oleh bigint NOT NULL,
    diunggah_pada timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT dokumen_tipe_check CHECK (((tipe)::text = ANY ((ARRAY['pdf'::character varying, 'jpg'::character varying, 'png'::character varying])::text[]))),
    CONSTRAINT dokumen_ukuran_check CHECK (((ukuran > 0) AND (ukuran <= 5242880)))
);


--
-- Name: dokumen_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dokumen_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dokumen_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dokumen_id_seq OWNED BY public.dokumen.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: permohonan_nomor_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permohonan_nomor_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permohonan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permohonan (
    id bigint NOT NULL,
    nomor character varying(20) DEFAULT ((('LI-'::text || (EXTRACT(year FROM CURRENT_TIMESTAMP))::text) || '-'::text) || lpad((nextval('public.permohonan_nomor_seq'::regclass))::text, 4, '0'::text)) NOT NULL,
    pemohon_id bigint NOT NULL,
    instansi character varying(100) NOT NULL,
    jenis_perkara character varying(60) NOT NULL,
    nomor_perkara character varying(40) NOT NULL,
    pengenal_sasaran character varying(60) NOT NULL,
    alasan text NOT NULL,
    tgl_mulai date NOT NULL,
    tgl_selesai date NOT NULL,
    urgensi character varying(10) NOT NULL,
    status public.status_permohonan DEFAULT 'DRAFT'::public.status_permohonan NOT NULL,
    dirujuk_dari_id bigint,
    dibuat_pada timestamp with time zone DEFAULT now() NOT NULL,
    diubah_pada timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_permohonan_tanggal CHECK ((tgl_selesai >= tgl_mulai)),
    CONSTRAINT permohonan_urgensi_check CHECK (((urgensi)::text = ANY ((ARRAY['RENDAH'::character varying, 'SEDANG'::character varying, 'TINGGI'::character varying])::text[])))
);


--
-- Name: permohonan_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permohonan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permohonan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permohonan_id_seq OWNED BY public.permohonan.id;


--
-- Name: persetujuan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.persetujuan (
    id bigint NOT NULL,
    permohonan_id bigint NOT NULL,
    level smallint NOT NULL,
    penyetuju_id bigint NOT NULL,
    keputusan character varying(10) NOT NULL,
    alasan text NOT NULL,
    waktu timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT persetujuan_alasan_check CHECK ((length(TRIM(BOTH FROM alasan)) > 0)),
    CONSTRAINT persetujuan_keputusan_check CHECK (((keputusan)::text = ANY ((ARRAY['SETUJU'::character varying, 'TOLAK'::character varying])::text[]))),
    CONSTRAINT persetujuan_level_check CHECK ((level = ANY (ARRAY[1, 2])))
);


--
-- Name: persetujuan_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.persetujuan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: persetujuan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.persetujuan_id_seq OWNED BY public.persetujuan.id;


--
-- Name: personal_access_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name text NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personal_access_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;


--
-- Name: riwayat_perubahan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riwayat_perubahan (
    id bigint NOT NULL,
    tabel character varying(50) NOT NULL,
    record_id bigint NOT NULL,
    kolom character varying(50) NOT NULL,
    nilai_lama text,
    nilai_baru text,
    pelaku_id bigint,
    waktu timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: riwayat_perubahan_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.riwayat_perubahan_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: riwayat_perubahan_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.riwayat_perubahan_id_seq OWNED BY public.riwayat_perubahan.id;


--
-- Name: riwayat_status; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riwayat_status (
    id bigint NOT NULL,
    permohonan_id bigint NOT NULL,
    status_lama public.status_permohonan,
    status_baru public.status_permohonan NOT NULL,
    pelaku_id bigint,
    alasan text,
    waktu timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: riwayat_status_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.riwayat_status_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: riwayat_status_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.riwayat_status_id_seq OWNED BY public.riwayat_status.id;


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    nama_peran character varying(30) NOT NULL,
    deskripsi text
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    nama_pengguna character varying(50) NOT NULL,
    nama_lengkap character varying(100) NOT NULL,
    email character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    role_id bigint NOT NULL,
    totp_secret text,
    totp_enabled boolean DEFAULT false NOT NULL,
    mfa_backup_codes text,
    status_aktif boolean DEFAULT true NOT NULL,
    percobaan_gagal smallint DEFAULT 0 NOT NULL,
    terkunci_hingga timestamp with time zone,
    dibuat_pada timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: audit_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_log ALTER COLUMN id SET DEFAULT nextval('public.audit_log_id_seq'::regclass);


--
-- Name: checklist_item id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checklist_item ALTER COLUMN id SET DEFAULT nextval('public.checklist_item_id_seq'::regclass);


--
-- Name: dokumen id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dokumen ALTER COLUMN id SET DEFAULT nextval('public.dokumen_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: permohonan id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permohonan ALTER COLUMN id SET DEFAULT nextval('public.permohonan_id_seq'::regclass);


--
-- Name: persetujuan id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persetujuan ALTER COLUMN id SET DEFAULT nextval('public.persetujuan_id_seq'::regclass);


--
-- Name: personal_access_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);


--
-- Name: riwayat_perubahan id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_perubahan ALTER COLUMN id SET DEFAULT nextval('public.riwayat_perubahan_id_seq'::regclass);


--
-- Name: riwayat_status id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status ALTER COLUMN id SET DEFAULT nextval('public.riwayat_status_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: audit_log audit_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_log
    ADD CONSTRAINT audit_log_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: checklist_item checklist_item_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checklist_item
    ADD CONSTRAINT checklist_item_pkey PRIMARY KEY (id);


--
-- Name: dokumen dokumen_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dokumen
    ADD CONSTRAINT dokumen_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: permohonan permohonan_nomor_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permohonan
    ADD CONSTRAINT permohonan_nomor_key UNIQUE (nomor);


--
-- Name: permohonan permohonan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permohonan
    ADD CONSTRAINT permohonan_pkey PRIMARY KEY (id);


--
-- Name: persetujuan persetujuan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persetujuan
    ADD CONSTRAINT persetujuan_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);


--
-- Name: riwayat_perubahan riwayat_perubahan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_perubahan
    ADD CONSTRAINT riwayat_perubahan_pkey PRIMARY KEY (id);


--
-- Name: riwayat_status riwayat_status_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status
    ADD CONSTRAINT riwayat_status_pkey PRIMARY KEY (id);


--
-- Name: roles roles_nama_peran_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_nama_peran_key UNIQUE (nama_peran);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: persetujuan uq_persetujuan_permohonan_level; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persetujuan
    ADD CONSTRAINT uq_persetujuan_permohonan_level UNIQUE (permohonan_id, level);


--
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- Name: users users_nama_pengguna_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_nama_pengguna_key UNIQUE (nama_pengguna);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: failed_jobs_connection_queue_failed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);


--
-- Name: idx_audit_log_aksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_log_aksi ON public.audit_log USING btree (aksi);


--
-- Name: idx_audit_log_hasil; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_log_hasil ON public.audit_log USING btree (hasil);


--
-- Name: idx_audit_log_user_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_log_user_id ON public.audit_log USING btree (user_id);


--
-- Name: idx_audit_log_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_log_waktu ON public.audit_log USING btree (waktu DESC);


--
-- Name: idx_checklist_permohonan_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_checklist_permohonan_id ON public.checklist_item USING btree (permohonan_id);


--
-- Name: idx_dokumen_permohonan_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_dokumen_permohonan_id ON public.dokumen USING btree (permohonan_id);


--
-- Name: idx_permohonan_dibuat_pada; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_permohonan_dibuat_pada ON public.permohonan USING btree (dibuat_pada DESC);


--
-- Name: idx_permohonan_diubah_pada; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_permohonan_diubah_pada ON public.permohonan USING btree (diubah_pada);


--
-- Name: idx_permohonan_pemohon_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_permohonan_pemohon_id ON public.permohonan USING btree (pemohon_id);


--
-- Name: idx_permohonan_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_permohonan_status ON public.permohonan USING btree (status);


--
-- Name: idx_persetujuan_penyetuju_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_persetujuan_penyetuju_id ON public.persetujuan USING btree (penyetuju_id);


--
-- Name: idx_persetujuan_permohonan_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_persetujuan_permohonan_id ON public.persetujuan USING btree (permohonan_id);


--
-- Name: idx_riwayat_perubahan_tabel_record; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_riwayat_perubahan_tabel_record ON public.riwayat_perubahan USING btree (tabel, record_id);


--
-- Name: idx_riwayat_perubahan_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_riwayat_perubahan_waktu ON public.riwayat_perubahan USING btree (waktu DESC);


--
-- Name: idx_riwayat_status_permohonan_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_riwayat_status_permohonan_id ON public.riwayat_status USING btree (permohonan_id);


--
-- Name: idx_riwayat_status_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_riwayat_status_waktu ON public.riwayat_status USING btree (waktu DESC);


--
-- Name: idx_users_role_id; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_users_role_id ON public.users USING btree (role_id);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: personal_access_tokens_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_expires_at_index ON public.personal_access_tokens USING btree (expires_at);


--
-- Name: personal_access_tokens_tokenable_type_tokenable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);


--
-- Name: audit_log trg_audit_log_no_truncate; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_audit_log_no_truncate BEFORE TRUNCATE ON public.audit_log FOR EACH STATEMENT EXECUTE FUNCTION public.fn_tolak_ubah_hapus_audit();


--
-- Name: audit_log trg_audit_log_no_update_delete; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_audit_log_no_update_delete BEFORE DELETE OR UPDATE ON public.audit_log FOR EACH ROW EXECUTE FUNCTION public.fn_tolak_ubah_hapus_audit();


--
-- Name: permohonan trg_permohonan_no_delete; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_permohonan_no_delete BEFORE DELETE ON public.permohonan FOR EACH ROW EXECUTE FUNCTION public.fn_tolak_hapus_permohonan();


--
-- Name: persetujuan trg_persetujuan_append_only; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_persetujuan_append_only BEFORE DELETE OR UPDATE ON public.persetujuan FOR EACH ROW EXECUTE FUNCTION public.fn_tolak_ubah_hapus_append_only();


--
-- Name: riwayat_perubahan trg_riwayat_perubahan_append_only; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_riwayat_perubahan_append_only BEFORE DELETE OR UPDATE ON public.riwayat_perubahan FOR EACH ROW EXECUTE FUNCTION public.fn_tolak_ubah_hapus_append_only();


--
-- Name: riwayat_status trg_riwayat_status_append_only; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_riwayat_status_append_only BEFORE DELETE OR UPDATE ON public.riwayat_status FOR EACH ROW EXECUTE FUNCTION public.fn_tolak_ubah_hapus_append_only();


--
-- Name: audit_log audit_log_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_log
    ADD CONSTRAINT audit_log_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: checklist_item checklist_item_diperiksa_oleh_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checklist_item
    ADD CONSTRAINT checklist_item_diperiksa_oleh_fkey FOREIGN KEY (diperiksa_oleh) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: checklist_item checklist_item_permohonan_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.checklist_item
    ADD CONSTRAINT checklist_item_permohonan_id_fkey FOREIGN KEY (permohonan_id) REFERENCES public.permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: dokumen dokumen_diunggah_oleh_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dokumen
    ADD CONSTRAINT dokumen_diunggah_oleh_fkey FOREIGN KEY (diunggah_oleh) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: dokumen dokumen_permohonan_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dokumen
    ADD CONSTRAINT dokumen_permohonan_id_fkey FOREIGN KEY (permohonan_id) REFERENCES public.permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: permohonan permohonan_dirujuk_dari_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permohonan
    ADD CONSTRAINT permohonan_dirujuk_dari_id_fkey FOREIGN KEY (dirujuk_dari_id) REFERENCES public.permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: permohonan permohonan_pemohon_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permohonan
    ADD CONSTRAINT permohonan_pemohon_id_fkey FOREIGN KEY (pemohon_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: persetujuan persetujuan_penyetuju_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persetujuan
    ADD CONSTRAINT persetujuan_penyetuju_id_fkey FOREIGN KEY (penyetuju_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: persetujuan persetujuan_permohonan_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.persetujuan
    ADD CONSTRAINT persetujuan_permohonan_id_fkey FOREIGN KEY (permohonan_id) REFERENCES public.permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: riwayat_perubahan riwayat_perubahan_pelaku_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_perubahan
    ADD CONSTRAINT riwayat_perubahan_pelaku_id_fkey FOREIGN KEY (pelaku_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: riwayat_status riwayat_status_pelaku_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status
    ADD CONSTRAINT riwayat_status_pelaku_id_fkey FOREIGN KEY (pelaku_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: riwayat_status riwayat_status_permohonan_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status
    ADD CONSTRAINT riwayat_status_permohonan_id_fkey FOREIGN KEY (permohonan_id) REFERENCES public.permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: users users_role_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_fkey FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict QSKy8TjXyXKbGfTsGHGaOJV7DS0X6oDYwAfy39IbIuKwHtzaaEx5OvvtdyO8UIv

