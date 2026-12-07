import Alpine from 'alpinejs'

if (document.getElementById('minecraft_username')) {
    import('./minecraft-preview').catch((error) => console.error('De Minecraft-preview kon niet worden geladen.', error))
}

window.Alpine = Alpine

Alpine.data('rulesSearch', () => ({
    query: '',
    get normalizedQuery() {
        return this.query.trim().toLocaleLowerCase('nl')
    },
    get resultLabel() {
        const total = this.$root.querySelectorAll('[data-rule-item]').length
        const matches = [...this.$root.querySelectorAll('[data-rule-item]')].filter((rule) => this.ruleMatches(rule)).length
        return this.normalizedQuery ? `${matches} van ${total} regels` : `${total} regels`
    },
    ruleMatches(rule) {
        return !this.normalizedQuery
            || rule.dataset.search.includes(this.normalizedQuery)
            || rule.closest('[data-rule-category]').dataset.category.includes(this.normalizedQuery)
    },
    categoryMatches(category) {
        return !this.normalizedQuery
            || category.dataset.category.includes(this.normalizedQuery)
            || [...category.querySelectorAll('[data-rule-item]')].some((rule) => rule.dataset.search.includes(this.normalizedQuery))
    },
    hasResults() {
        return [...this.$root.querySelectorAll('[data-rule-item]')].some((rule) => this.ruleMatches(rule))
    },
}))

Alpine.data('copyServerAddress', () => ({
    copied: false,
    copyError: false,
    async copy() {
        try {
            await navigator.clipboard.writeText('play.vunex.nl')
            this.copied = true
            this.copyError = false
            window.setTimeout(() => { this.copied = false }, 1800)
        } catch {
            this.copyError = true
        }
    },
}))

Alpine.data('companyRegistry', () => ({
    search: '',
    selectedType: '',
    selectedStatus: '',
    companies: { data: [], current_page: 1, last_page: 1, total: 0 },
    loading: true,
    error: '',
    page: 1,
    requestController: null,
    searchUrl: '',
    detailUrlTemplate: '',
    init() {
        this.searchUrl = this.$root.dataset.searchUrl
        this.detailUrlTemplate = this.$root.dataset.detailUrl
        this.fetchCompanies()
    },
    applyFilters() {
        this.page = 1
        this.fetchCompanies()
    },
    async fetchCompanies() {
        this.requestController?.abort()
        const controller = new AbortController()
        this.requestController = controller
        this.loading = true
        this.error = ''

        const parameters = new URLSearchParams({
            search: this.search,
            type: this.selectedType,
            status: this.selectedStatus,
            page: String(this.page),
        })

        try {
            const response = await fetch(`${this.searchUrl}?${parameters}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
            if (!response.ok) throw new Error('Het bedrijvenregister kon niet worden geladen.')
            this.companies = await response.json()
            this.page = this.companies.current_page
        } catch (error) {
            if (error.name !== 'AbortError') this.error = error.message || 'Het bedrijvenregister kon niet worden geladen.'
        } finally {
            if (this.requestController === controller) this.loading = false
        }
    },
    setPage(page) {
        if (page < 1 || page > this.companies.last_page || page === this.page) return
        this.page = page
        this.fetchCompanies()
    },
    detailUrl(id) {
        return this.detailUrlTemplate.replace('__ID__', encodeURIComponent(id))
    },
}))

Alpine.data('educationMindmap', () => ({
    wires: [],
    resizeObserver: null,
    handleResize: null,
    init() {
        this.handleResize = () => this.drawWires()
        window.addEventListener('resize', this.handleResize)
        this.$nextTick(() => {
            const board = this.$root
            if (window.ResizeObserver) {
                this.resizeObserver = new window.ResizeObserver(this.handleResize)
                this.resizeObserver.observe(board)
                board.querySelectorAll('[data-course-id]').forEach((node) => this.resizeObserver.observe(node))
            }
            this.drawWires()
        })
    },
    destroy() {
        this.resizeObserver?.disconnect()
        window.removeEventListener('resize', this.handleResize)
    },
    drawWires() {
        const board = this.$root
        const wireLayer = board.querySelector('.omt-learning-map-wires')
        const width = board.scrollWidth
        const height = board.scrollHeight
        wireLayer.style.width = `${width}px`
        wireLayer.style.height = `${height}px`
        wireLayer.setAttribute('viewBox', `0 0 ${width} ${height}`)
        const wireBounds = wireLayer.getBoundingClientRect()

        const nodes = [...board.querySelectorAll('[data-course-id]')]
        const nodesById = new Map(nodes.map((node) => [node.dataset.courseId, node]))
        this.wires = nodes.flatMap((node) => {
            const prerequisites = JSON.parse(node.dataset.prerequisites || '[]')
            const target = node.getBoundingClientRect()
            return prerequisites.flatMap((prerequisiteId) => {
                const sourceNode = nodesById.get(String(prerequisiteId))
                if (!sourceNode) return []

                const source = sourceNode.getBoundingClientRect()
                const startX = source.right - wireBounds.left
                const startY = source.top + source.height / 2 - wireBounds.top
                const endX = target.left - wireBounds.left
                const endY = target.top + target.height / 2 - wireBounds.top
                const curve = Math.max(28, (endX - startX) / 2)
                return [`M ${startX} ${startY} C ${startX + curve} ${startY}, ${endX - curve} ${endY}, ${endX} ${endY}`]
            })
        })
    },
}))

Alpine.data('siteChat', (config) => ({
    ...config,
    open: false,
    available: false,
    conversation: null,
    messages: [],
    visitorName: '',
    draft: '',
    error: '',
    sending: false,
    timer: null,
    init() {
        this.refresh()
        this.timer = window.setInterval(() => this.refresh(), 30000)
    },
    destroy() {
        window.clearInterval(this.timer)
    },
    toggleChat() {
        this.open = !this.open
        window.clearInterval(this.timer)
        if (this.open) {
            this.refresh()
            this.timer = window.setInterval(() => this.refresh(), 4000)
        } else {
            this.timer = window.setInterval(() => this.refresh(), 30000)
        }
    },
    async refresh() {
        try {
            const response = await fetch(this.statusUrl, { headers: { Accept: 'application/json' } })
            if (!response.ok) throw new Error('De chatstatus kon niet worden opgehaald.')
            const data = await response.json()
            this.available = data.available
            this.conversation = data.conversation
            this.messages = data.messages
            if (this.conversation && !this.visitorName) this.visitorName = this.conversation.visitor_name
            this.error = ''
            this.scrollToLatest()
        } catch (error) {
            this.error = error.message || 'De chat is tijdelijk niet bereikbaar.'
        }
    },
    async start() {
        await this.sendRequest(this.startUrl, {
            visitor_name: this.visitorName,
            body: this.draft,
        }, (data) => {
            this.conversation = data.conversation
            this.messages = data.messages
            this.draft = ''
        })
    },
    async send() {
        await this.sendRequest(this.sendUrl, { body: this.draft }, () => {
            this.draft = ''
            this.refresh()
        })
    },
    async sendRequest(url, payload, onSuccess) {
        if (this.sending) return
        this.sending = true
        this.error = ''
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify(payload),
            })
            const data = await response.json()
            if (!response.ok) throw new Error(data.message || 'Je bericht kon niet worden verstuurd.')
            onSuccess(data)
            this.$nextTick(() => this.scrollToLatest())
        } catch (error) {
            this.error = error.message || 'Je bericht kon niet worden verstuurd.'
        } finally {
            this.sending = false
        }
    },
    scrollToLatest() {
        this.$nextTick(() => {
            if (this.$refs.messages) this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight
        })
    },
}))

Alpine.data('staffChat', (config) => ({
    ...config,
    conversations: [],
    selected: null,
    messages: [],
    draft: '',
    error: '',
    sending: false,
    timer: null,
    async init() {
        const requestedConversationId = new URLSearchParams(window.location.search).get('conversation')
        await this.refresh()
        if (requestedConversationId) {
            const conversation = this.conversations.find((item) => item.id === requestedConversationId)
            if (conversation) {
                await this.select(conversation)
            } else {
                await this.selectConversationId(requestedConversationId)
            }
        }
        this.timer = window.setInterval(() => this.refresh(), 3000)
    },
    destroy() {
        window.clearInterval(this.timer)
    },
    async refresh() {
        try {
            const response = await fetch(this.conversationsUrl, { headers: { Accept: 'application/json' } })
            if (!response.ok) throw new Error('De gesprekken konden niet worden opgehaald.')
            const data = await response.json()
            this.conversations = data.conversations
            if (this.selected) {
                const updated = this.conversations.find((conversation) => conversation.id === this.selected.id)
                if (!updated && this.selected.status === 'open') {
                    this.selected = null
                    this.messages = []
                } else {
                    if (updated) this.selected = updated
                    await this.loadMessages()
                }
            }
            this.error = ''
        } catch (error) {
            this.error = error.message || 'De livechat is tijdelijk niet bereikbaar.'
        }
    },
    async select(conversation) {
        this.selected = conversation
        this.error = ''
        try {
            await this.loadMessages()
        } catch (error) {
            this.error = error.message || 'De berichten konden niet worden opgehaald.'
        }
    },
    async selectConversationId(conversationId) {
        this.selected = { id: conversationId, status: 'closed' }
        this.error = ''
        try {
            await this.loadMessages()
        } catch (error) {
            this.selected = null
            this.error = error.message || 'Het gesprek kon niet worden opgehaald.'
        }
    },
    async loadMessages() {
        if (!this.selected) return
        const url = this.messagesUrl.replace('__ID__', encodeURIComponent(this.selected.id))
        const response = await fetch(url, { headers: { Accept: 'application/json' } })
        if (!response.ok) throw new Error('De berichten konden niet worden opgehaald.')
        const data = await response.json()
        this.messages = data.messages
        this.selected = { ...this.selected, ...data.conversation }
        this.$nextTick(() => {
            if (this.$refs.messages) this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight
        })
    },
    async reply() {
        if (!this.selected || this.sending) return
        this.sending = true
        this.error = ''
        const url = this.replyUrl.replace('__ID__', encodeURIComponent(this.selected.id))
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ body: this.draft }),
            })
            const data = await response.json()
            if (!response.ok) throw new Error(data.message || 'Je antwoord kon niet worden verstuurd.')
            this.draft = ''
            await this.loadMessages()
            await this.refresh()
        } catch (error) {
            this.error = error.message || 'Je antwoord kon niet worden verstuurd.'
        } finally {
            this.sending = false
        }
    },
    async closeConversation() {
        if (!this.selected) return
        const url = this.closeUrl.replace('__ID__', encodeURIComponent(this.selected.id))
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            })
            if (!response.ok) throw new Error('Het gesprek kon niet worden gesloten.')
            this.selected = null
            this.messages = []
            await this.refresh()
        } catch (error) {
            this.error = error.message || 'Het gesprek kon niet worden gesloten.'
        }
    },
}))

Alpine.start()
