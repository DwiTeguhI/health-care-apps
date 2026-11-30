create type employee_positions as enum ('manager', 'supervisor', 'staff');

create type employee_services as enum ('clinic', 'homecare', 'hybrid');

create type genders as enum ('man', 'woman');

create type patient_aliases as enum ('tuan', 'nyonya', 'nona');

create type type_addresses as enum ('ktp', 'lain');

create type user_roles as enum ('superadmin', 'admin', 'doctor', 'nurse', 'patient');

create type type_adjust as enum ('stockin', 'stockout');

create type type_dosage as enum ('tablet', 'capsule', 'syrup', 'inhaler', 'etc');

create type appointment_type as enum ('in_clinic', 'homecare');

create type appointment_status as enum ('pending', 'confirmed', 'completed', 'canceled');

create type payment_status as enum ('unpaid', 'paid', 'refunded');

create table if not exists users
(
    id             bigserial
        primary key,
    username       varchar(50)                         not null
        unique,
    email          varchar(100)                        not null
        unique,
    password       text                                not null,
    role           clinic_management.user_roles        not null,
    remember_token text,
    is_active      boolean   default true              not null,
    created_at     timestamp default CURRENT_TIMESTAMP not null,
    updated_at     timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists employees
(
    id           bigserial
        primary key,
    userid       bigint,
    full_name    varchar(150)                        not null,
    phone_number varchar(16),
    department   bigint,
    specialist   bigint,
    position     clinic_management.employee_positions,
    created_at   timestamp default CURRENT_TIMESTAMP not null,
    updated_at   timestamp default CURRENT_TIMESTAMP not null
);

create index if not exists employees_index_2
    on employees (full_name);

create table if not exists employee_docs
(
    id                       bigserial
        primary key,
    employee_id              bigint                              not null,
    sip_number               varchar(30),
    sip_doc                  varchar(50),
    certificate_degree       varchar(80),
    certificate_competition1 varchar(80),
    certificate_competition2 varchar(80),
    certificate_competition3 varchar(80),
    created_at               timestamp default CURRENT_TIMESTAMP not null,
    updated_at               timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists employee_schedules
(
    id          bigserial
        primary key,
    employee_id bigint                              not null,
    type        clinic_management.employee_services not null,
    shift_date  date                                not null,
    start_time  time                                not null,
    end_time    time                                not null,
    max_session integer   default 1                 not null,
    per_session integer   default 60                not null,
    created_at  timestamp default CURRENT_TIMESTAMP not null
);

comment on column employee_schedules.per_session is 'minutes';

create index if not exists employee_schedules_index_2
    on employee_schedules (shift_date);

create table if not exists employee_sessions
(
    id          bigserial
        primary key,
    schedule_id bigint                              not null,
    start_time  time                                not null,
    note        text                                not null,
    created_at  timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists patients
(
    id              bigserial
        primary key,
    userid          bigint,
    medical_number  varchar(50)                         not null
        unique,
    full_name       varchar(150)                        not null,
    identity_number varchar(25)                         not null
        unique,
    alias           clinic_management.patient_aliases   not null,
    birthdate       date                                not null,
    religion        varchar(30),
    marital         varchar(30),
    education_level varchar(70),
    gender          clinic_management.genders,
    phone_number    varchar(16),
    email           varchar(100),
    created_at      timestamp default CURRENT_TIMESTAMP not null,
    updated_at      timestamp default CURRENT_TIMESTAMP not null
);

comment on column patients.identity_number is 'NIK';

create table if not exists patient_contacts
(
    id         bigserial
        primary key,
    patient_id bigint                              not null,
    name       varchar(100)                        not null,
    status     varchar(50),
    phone      varchar(16)                         not null,
    is_primary boolean   default false             not null,
    created_at timestamp default CURRENT_TIMESTAMP not null,
    updated_at timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists patient_addresses
(
    id         bigserial
        primary key,
    patient_id bigint                              not null,
    type       clinic_management.type_addresses    not null,
    detail     text                                not null,
    is_primary boolean   default false             not null,
    created_at timestamp default CURRENT_TIMESTAMP not null,
    updated_at timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists password_reset_tokens
(
    email      varchar(100)                        not null
        primary key,
    token      varchar(255)                        not null,
    created_at timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists sessions
(
    id            varchar(255) not null
        primary key,
    user_id       bigint,
    ip_address    varchar(45) default NULL::character varying,
    user_agent    text,
    payload       text         not null,
    last_activity integer      not null
);

create index if not exists sessions_user_id_index
    on sessions (user_id);

create index if not exists sessions_last_activity_index
    on sessions (last_activity);

create table if not exists clinic_medicines
(
    id                bigserial
        primary key,
    name              varchar(100)                        not null,
    generic_name      varchar(100)                        not null,
    brand_name        varchar(100)                        not null,
    type_dosage       clinic_management.type_dosage       not null,
    strength_dosage   varchar(50)                         not null,
    unit              varchar(20)                         not null,
    description       text,
    side_effects      text                                not null,
    contraindications text                                not null,
    note              text,
    use_prescription  boolean   default false             not null,
    created_at        timestamp default CURRENT_TIMESTAMP not null,
    updated_at        timestamp default CURRENT_TIMESTAMP not null
);

create index if not exists clinic_medicines_index_cmdc_name
    on clinic_medicines (name, generic_name);

create table if not exists clinic_inventories
(
    id             bigserial
        primary key,
    medicine_id    bigint,
    batch_number   varchar(10)                                not null,
    expired        date                                       not null,
    stock          integer                                    not null,
    min_stock      integer          default 0                 not null,
    price_purchase double precision default 0                 not null,
    price_sale     double precision default 0                 not null,
    date_create    date                                       not null,
    date_purchase  date                                       not null,
    created_at     timestamp        default CURRENT_TIMESTAMP not null,
    updated_at     timestamp        default CURRENT_TIMESTAMP not null
);

create index if not exists clinic_inventories_index_cinvt
    on clinic_inventories (batch_number);

create table if not exists clinic_departments
(
    id         bigserial
        primary key,
    code       varchar(10)                         not null
        unique,
    name       varchar(80)                         not null,
    is_active  boolean   default true              not null,
    created_at timestamp default CURRENT_TIMESTAMP not null,
    updated_at timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists clinic_stock_adjustments
(
    id           bigserial
        primary key,
    inventory_id bigint,
    type         clinic_management.type_adjust       not null,
    count        integer   default 0                 not null,
    note         varchar(150),
    created_by   varchar(150)                        not null,
    created_at   timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists clinic_procedures
(
    id             bigserial
        primary key,
    procedures     varchar(70)                                not null,
    detail         text                                       not null,
    price          double precision default 0                 not null,
    allow_homecare boolean          default false             not null,
    homecare_fee   double precision default 0                 not null,
    created_at     timestamp        default CURRENT_TIMESTAMP not null,
    updated_at     timestamp        default CURRENT_TIMESTAMP not null
);

comment on table clinic_procedures is 'this is service catalog';

create table if not exists clinic_notifications
(
    id          bigserial
        primary key,
    title       varchar(100)                        not null,
    description text                                not null,
    is_read     boolean   default false             not null,
    used_for    bigint                              not null,
    route_to    varchar(30),
    created_at  timestamp default CURRENT_TIMESTAMP not null,
    updated_at  timestamp default CURRENT_TIMESTAMP not null
);

create index if not exists clinic_notifications_index_clc_ntf
    on clinic_notifications (title, used_for);

create table if not exists services
(
    id                   bigserial
        primary key,
    name                 varchar(100)                             not null,
    base_price           numeric(12, 2) default 0.00              not null,
    is_homecare_eligible boolean        default false             not null,
    homecare_travel_fee  numeric(12, 2) default 0.00              not null,
    is_active            boolean        default true              not null,
    created_at           timestamp      default CURRENT_TIMESTAMP not null,
    updated_at           timestamp      default CURRENT_TIMESTAMP not null
);

create table if not exists appointments
(
    id               bigserial
        primary key,
    patient_id       bigint                                                                                       not null
        constraint fk_appointment_patient
            references patients
            on delete cascade,
    employee_id      bigint                                                                                       not null
        constraint fk_appointment_employee
            references employees
            on delete restrict,
    service_id       bigint                                                                                       not null
        constraint fk_appointment_service
            references services
            on delete restrict,
    session_id       bigint,
    type             clinic_management.appointment_type                                                           not null,
    appointment_date date                                                                                         not null,
    appointment_time time                                                                                         not null,
    status           clinic_management.appointment_status default 'pending'::clinic_management.appointment_status not null,
    homecare_address text,
    created_at       timestamp                            default CURRENT_TIMESTAMP                               not null,
    updated_at       timestamp                            default CURRENT_TIMESTAMP                               not null
);

create table if not exists transactions
(
    id                bigserial
        primary key,
    appointment_id    bigint                                                                              not null
        constraint fk_transaction_appointment
            references appointments
            on delete cascade,
    subtotal_amount   numeric(12, 2)                   default 0.00                                       not null,
    travel_fee_amount numeric(12, 2)                   default 0.00                                       not null,
    total_amount      numeric(12, 2)                   default 0.00                                       not null,
    payment_status    clinic_management.payment_status default 'unpaid'::clinic_management.payment_status not null,
    payment_method    varchar(50),
    paid_at           timestamp,
    created_at        timestamp                        default CURRENT_TIMESTAMP                          not null,
    updated_at        timestamp                        default CURRENT_TIMESTAMP                          not null
);

create table if not exists invoice_items
(
    id             bigserial
        primary key,
    transaction_id bigint            not null
        constraint fk_invoice_item_transaction
            references transactions
            on delete cascade,
    item_name      varchar(150)      not null,
    quantity       integer default 1 not null,
    unit_price     numeric(12, 2)    not null,
    subtotal       numeric(12, 2)    not null
);

create table if not exists landing_settings
(
    id             bigserial
        primary key,
    hero_title     varchar(150),
    hero_subtitle  text,
    about_us_text  text,
    contact_phone  varchar(20),
    contact_email  varchar(100),
    clinic_address text,
    is_active      boolean   default true              not null,
    updated_at     timestamp default CURRENT_TIMESTAMP not null
);

create table if not exists medical_records
(
    id             bigserial
        primary key,
    appointment_id bigint                              not null
        unique
        constraint fk_record_appointment
            references appointments
            on delete cascade,
    patient_id     bigint                              not null
        constraint fk_record_patient
            references patients
            on delete cascade,
    employee_id    bigint                              not null
        constraint fk_record_employee
            references employees
            on delete restrict,
    blood_pressure varchar(20),
    heart_rate     integer,
    temperature    numeric(4, 2),
    symptoms       text,
    diagnoses      text,
    doctor_notes   text,
    created_at     timestamp default CURRENT_TIMESTAMP not null,
    updated_at     timestamp default CURRENT_TIMESTAMP not null
);
