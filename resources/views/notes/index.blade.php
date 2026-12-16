@extends('layouts.app')

@section('title', 'Мои заметки')

@section('content')
<div id="app" v-cloak>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="h4 mb-1">Мои заметки</h2>
            <div class="text-muted small">
                Всего: @{{ stats.total }} · Выполнено: @{{ stats.done }} · Закреплено: @{{ stats.pinned }}
            </div>
        </div>
        <button
            type="button"
            class="btn btn-secondary btn-sm"
            :disabled="isLoading || isSyncing"
            @click="fetchNotes"
        >
            <span v-if="isLoading" class="spinner-border spinner-border-sm me-1"></span>
            Обновить с сервера
        </button>
    </div>

    <div v-if="successMessage" class="alert-success">
        @{{ successMessage }}
    </div>

    <div v-if="errorMessage" class="alert-danger">
        <div><b>Ошибка:</b> @{{ errorMessage }}</div>
        <ul v-if="Object.keys(validationErrors).length">
            <li v-for="(messages, field) in validationErrors" :key="field">
                @{{ messages[0] }}
            </li>
        </ul>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <h2>@{{ isEditing ? 'Редактировать заметку #' + editingId : 'Новая заметка' }}</h2>

                <form @submit.prevent="saveNote" novalidate>
                    <div class="form-group">
                        <label for="note-title" class="form-label">Заголовок:</label>
                        <input
                            id="note-title"
                            type="text"
                            class="form-control"
                            :class="{ error: validationErrors.title }"
                            v-model.trim="form.title"
                            :disabled="isSyncing"
                            placeholder="Например: Подготовить отчёт"
                        >
                    </div>

                    <div class="form-group">
                        <label for="note-content" class="form-label">Текст заметки:</label>
                        <textarea
                            id="note-content"
                            rows="4"
                            class="form-control"
                            :class="{ error: validationErrors.content }"
                            v-model.trim="form.content"
                            :disabled="isSyncing"
                            placeholder="Подробности заметки..."
                        ></textarea>
                    </div>

                    <div class="row g-2 form-group">
                        <div class="col-sm-6">
                            <label for="note-category" class="form-label">Категория:</label>
                            <select
                                id="note-category"
                                class="form-select"
                                :class="{ error: validationErrors.category }"
                                v-model="form.category"
                                :disabled="isSyncing"
                            >
                                <option v-for="(label, key) in categories" :key="key" :value="key">
                                    @{{ label }}
                                </option>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="note-color" class="form-label">Цвет карточки:</label>
                            <select
                                id="note-color"
                                class="form-select"
                                :class="{ error: validationErrors.color }"
                                v-model="form.color"
                                :disabled="isSyncing"
                            >
                                <option v-for="(label, key) in colors" :key="key" :value="key">
                                    @{{ label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Приоритет:</label>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check" v-for="(label, key) in priorities" :key="key">
                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="priority"
                                    :id="'priority-' + key"
                                    :value="key"
                                    v-model="form.priority"
                                    :disabled="isSyncing"
                                >
                                <label class="form-check-label" :for="'priority-' + key">
                                    @{{ label }}
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group d-flex flex-column gap-2">
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="note-pinned"
                                v-model="form.is_pinned"
                                :disabled="isSyncing"
                            >
                            <label class="form-check-label" for="note-pinned">
                                Закрепить заметку сверху
                            </label>
                        </div>

                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="note-done"
                                v-model="form.is_done"
                                :disabled="isSyncing"
                            >
                            <label class="form-check-label" for="note-done">
                                Отметить как выполненную
                            </label>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button
                            type="submit"
                            class="btn btn-primary flex-grow-1"
                            :disabled="isSyncing"
                        >
                            <span v-if="isSyncing" class="spinner-border spinner-border-sm me-1"></span>
                            @{{ isEditing ? 'Сохранить изменения' : 'Добавить заметку' }}
                        </button>

                        <button
                            v-if="isEditing"
                            type="button"
                            class="btn btn-secondary"
                            :disabled="isSyncing"
                            @click="cancelEdit"
                        >
                            Отмена
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <h2>Фильтры и поиск</h2>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <input
                            type="text"
                            class="form-control"
                            v-model.trim="filters.search"
                            placeholder="Поиск по заголовку или тексту..."
                        >
                    </div>

                    <div class="col-sm-6">
                        <select class="form-select" v-model="filters.sort">
                            <option value="newest">Сначала новые</option>
                            <option value="oldest">Сначала старые</option>
                            <option value="priority">По приоритету</option>
                        </select>
                    </div>

                    <div class="col-sm-6">
                        <select class="form-select" v-model="filters.category">
                            <option value="">Все категории</option>
                            <option v-for="(label, key) in categories" :key="key" :value="key">
                                @{{ label }}
                            </option>
                        </select>
                    </div>

                    <div class="col-sm-6">
                        <select class="form-select" v-model="filters.color">
                            <option value="">Все цвета</option>
                            <option v-for="(label, key) in colors" :key="key" :value="key">
                                @{{ label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-2 small">
                    <span class="text-muted">Приоритет:</span>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="radio" id="filter-prio-all" value="" v-model="filters.priority">
                        <label class="form-check-label" for="filter-prio-all">Все</label>
                    </div>
                    <div class="form-check mb-0" v-for="(label, key) in priorities" :key="'f-' + key">
                        <input class="form-check-input" type="radio" :id="'filter-prio-' + key" :value="key" v-model="filters.priority">
                        <label class="form-check-label" :for="'filter-prio-' + key">@{{ label }}</label>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small">
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="filter-pinned" v-model="filters.onlyPinned">
                            <label class="form-check-label" for="filter-pinned">Только закреплённые</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="filter-hide-done" v-model="filters.hideDone">
                            <label class="form-check-label" for="filter-hide-done">Скрыть выполненные</label>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" @click="resetFilters">Сбросить</button>
                </div>
            </div>

            <div v-if="isLoading" class="card text-center text-muted py-4">
                <div class="spinner-border spinner-border-sm mx-auto mb-2"></div>
                Загрузка заметок с сервера...
            </div>

            <div v-else-if="filteredNotes.length > 0" class="d-flex flex-column gap-3">
                <div
                    v-for="note in filteredNotes"
                    :key="note.id"
                    class="note-item"
                    :class="[
                        'note-color-' + (note.color || 'default'),
                        { 'note-done': note.is_done, 'note-pinned': note.is_pinned }
                    ]"
                >
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                            <input
                                class="form-check-input mt-0 flex-shrink-0"
                                type="checkbox"
                                :checked="note.is_done"
                                :disabled="busyNoteId === note.id"
                                @change="toggleDone(note)"
                                title="Отметить выполненной"
                            >
                            <h3 class="h6 mb-0 note-title">
                                @{{ note.title }}
                            </h3>
                        </div>

                        <div class="d-flex flex-wrap gap-1 flex-shrink-0">
                            <span v-if="note.is_pinned" class="badge badge-pending">Закреплено</span>
                            <span class="badge">@{{ categories[note.category] || note.category }}</span>
                            <span class="badge" :class="priorityBadgeClass(note.priority)">
                                @{{ priorities[note.priority] || note.priority }}
                            </span>
                        </div>
                    </div>

                    <p class="note-content mb-2">@{{ note.content }}</p>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                        <small class="text-muted">
                            #@{{ note.id }} · @{{ formatDate(note.created_at) }}
                        </small>
                        <div class="d-flex gap-1">
                            <button
                                type="button"
                                class="btn btn-secondary btn-sm"
                                :disabled="busyNoteId === note.id"
                                @click="togglePin(note)"
                            >
                                @{{ note.is_pinned ? 'Открепить' : 'Закрепить' }}
                            </button>
                            <button
                                type="button"
                                class="btn btn-secondary btn-sm"
                                :disabled="busyNoteId === note.id"
                                @click="startEdit(note)"
                            >
                                Изменить
                            </button>
                            <button
                                type="button"
                                class="btn btn-danger btn-sm"
                                :disabled="busyNoteId === note.id"
                                @click="deleteNote(note)"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="card text-center text-muted py-4">
                @{{ notes.length === 0 ? 'Заметок пока нет. Добавьте первую заметку слева.' : 'По заданным фильтрам ничего не найдено.' }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
<script>
    const { createApp } = Vue;

    createApp({
        data() {
            return {
                notes: [],
                categories: @json($categories),
                colors: @json($colors),
                priorities: @json($priorities),
                endpoints: {
                    index: @json(route('api.notes.index')),
                    store: @json(route('api.notes.store')),
                    base: @json(url('/api/notes')),
                },
                isLoading: false,
                isSyncing: false,
                busyNoteId: null,
                errorMessage: '',
                successMessage: '',
                validationErrors: {},
                editingId: null,
                form: {
                    title: '',
                    content: '',
                    category: 'personal',
                    color: 'default',
                    priority: 'medium',
                    is_pinned: false,
                    is_done: false,
                },
                filters: {
                    search: '',
                    category: '',
                    color: '',
                    priority: '',
                    onlyPinned: false,
                    hideDone: false,
                    sort: 'newest',
                },
            };
        },
        computed: {
            isEditing() {
                return this.editingId !== null;
            },
            stats() {
                return {
                    total: this.notes.length,
                    done: this.notes.filter(n => n.is_done).length,
                    pinned: this.notes.filter(n => n.is_pinned).length,
                };
            },
            filteredNotes() {
                const search = this.filters.search.toLowerCase();
                const priorityWeight = { high: 3, medium: 2, low: 1 };

                const result = this.notes.filter(note => {
                    if (this.filters.category && note.category !== this.filters.category) {
                        return false;
                    }
                    if (this.filters.color && note.color !== this.filters.color) {
                        return false;
                    }
                    if (this.filters.priority && note.priority !== this.filters.priority) {
                        return false;
                    }
                    if (this.filters.onlyPinned && !note.is_pinned) {
                        return false;
                    }
                    if (this.filters.hideDone && note.is_done) {
                        return false;
                    }
                    if (search) {
                        const haystack = `${note.title} ${note.content}`.toLowerCase();
                        if (!haystack.includes(search)) {
                            return false;
                        }
                    }
                    return true;
                });

                return result.sort((a, b) => {
                    if (a.is_pinned !== b.is_pinned) {
                        return a.is_pinned ? -1 : 1;
                    }
                    if (this.filters.sort === 'priority') {
                        return (priorityWeight[b.priority] || 0) - (priorityWeight[a.priority] || 0);
                    }
                    if (this.filters.sort === 'oldest') {
                        return new Date(a.created_at) - new Date(b.created_at);
                    }
                    return new Date(b.created_at) - new Date(a.created_at);
                });
            },
        },
        mounted() {
            this.fetchNotes();
        },
        methods: {
            getCsrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.getAttribute('content') : '';
            },
            clearMessages() {
                this.errorMessage = '';
                this.successMessage = '';
                this.validationErrors = {};
            },
            async request(url, options = {}) {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.getCsrfToken(),
                        ...(options.headers || {}),
                    },
                    ...options,
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const err = new Error(data.message || 'Ошибка синхронизации с сервером.');
                    err.status = response.status;
                    err.errors = data.errors || {};
                    throw err;
                }

                return data;
            },
            handleError(error) {
                if (error.status === 422) {
                    this.errorMessage = 'Проверьте корректность заполнения полей.';
                    this.validationErrors = error.errors || {};
                } else {
                    this.errorMessage = error.message || 'Нет соединения с сервером. Изменения не сохранены.';
                }
            },
            async fetchNotes() {
                this.clearMessages();
                this.isLoading = true;

                try {
                    this.notes = await this.request(this.endpoints.index, { method: 'GET' });
                } catch (error) {
                    this.handleError(error);
                } finally {
                    this.isLoading = false;
                }
            },
            async saveNote() {
                this.clearMessages();
                this.isSyncing = true;

                const isUpdate = this.isEditing;
                const url = isUpdate
                    ? `${this.endpoints.base}/${this.editingId}`
                    : this.endpoints.store;
                const method = isUpdate ? 'PUT' : 'POST';

                try {
                    const saved = await this.request(url, {
                        method,
                        body: JSON.stringify(this.form),
                    });

                    if (isUpdate) {
                        const idx = this.notes.findIndex(n => n.id === saved.id);
                        if (idx !== -1) {
                            this.notes.splice(idx, 1, saved);
                        }
                        this.successMessage = `Заметка #${saved.id} обновлена.`;
                    } else {
                        this.notes.unshift(saved);
                        this.successMessage = `Заметка #${saved.id} сохранена на сервере.`;
                    }

                    this.resetForm();
                } catch (error) {
                    this.handleError(error);
                } finally {
                    this.isSyncing = false;
                }
            },
            startEdit(note) {
                this.clearMessages();
                this.editingId = note.id;
                this.form = {
                    title: note.title,
                    content: note.content,
                    category: note.category || 'personal',
                    color: note.color || 'default',
                    priority: note.priority,
                    is_pinned: Boolean(note.is_pinned),
                    is_done: Boolean(note.is_done),
                };
            },
            cancelEdit() {
                this.clearMessages();
                this.resetForm();
            },
            resetForm() {
                this.editingId = null;
                this.form = {
                    title: '',
                    content: '',
                    category: 'personal',
                    color: 'default',
                    priority: 'medium',
                    is_pinned: false,
                    is_done: false,
                };
            },
            resetFilters() {
                this.filters = {
                    search: '',
                    category: '',
                    color: '',
                    priority: '',
                    onlyPinned: false,
                    hideDone: false,
                    sort: 'newest',
                };
            },
            async toggleDone(note) {
                this.errorMessage = '';
                this.busyNoteId = note.id;

                try {
                    const updated = await this.request(`${this.endpoints.base}/${note.id}/toggle-done`, {
                        method: 'PATCH',
                    });
                    const idx = this.notes.findIndex(n => n.id === updated.id);
                    if (idx !== -1) {
                        this.notes.splice(idx, 1, updated);
                    }
                } catch (error) {
                    this.handleError(error);
                } finally {
                    this.busyNoteId = null;
                }
            },
            async togglePin(note) {
                this.errorMessage = '';
                this.busyNoteId = note.id;

                try {
                    const updated = await this.request(`${this.endpoints.base}/${note.id}/toggle-pin`, {
                        method: 'PATCH',
                    });
                    const idx = this.notes.findIndex(n => n.id === updated.id);
                    if (idx !== -1) {
                        this.notes.splice(idx, 1, updated);
                    }
                } catch (error) {
                    this.handleError(error);
                } finally {
                    this.busyNoteId = null;
                }
            },
            async deleteNote(note) {
                this.clearMessages();
                this.busyNoteId = note.id;

                try {
                    await this.request(`${this.endpoints.base}/${note.id}`, {
                        method: 'DELETE',
                    });
                    this.notes = this.notes.filter(n => n.id !== note.id);
                    if (this.editingId === note.id) {
                        this.resetForm();
                    }
                    this.successMessage = `Заметка #${note.id} удалена.`;
                } catch (error) {
                    this.handleError(error);
                } finally {
                    this.busyNoteId = null;
                }
            },
            priorityBadgeClass(priority) {
                if (priority === 'high') return 'badge-important';
                if (priority === 'medium') return 'badge-pending';
                return 'badge-published';
            },
            formatDate(value) {
                if (!value) return '';
                return new Date(value).toLocaleString('ru-RU', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                });
            },
        },
    }).mount('#app');
</script>
@endpush