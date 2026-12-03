/*
 * Assistant chat page (App\Filament\Pages\AssistantChat).
 *
 *  - assistantScroll: keeps the message list scrolled to the newest message,
 *    including after Livewire re-renders it (new reply, typing bubble).
 *  - assistantComposer: Enter sends, Ctrl/Shift+Enter is a new line, and the
 *    box grows with its text.
 *  - assistantVoice: microphone button. Records, re-encodes to 16 kHz mono WAV
 *    (MediaRecorder WebM has no duration header and GapGPT rejects it with
 *    "webm duration parsing requires full EBML parser"), uploads through
 *    Livewire and asks the server to transcribe it into the message box.
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('assistantScroll', () => ({
        init() {
            const toBottom = () => { this.$el.scrollTop = this.$el.scrollHeight }
            toBottom()
            new MutationObserver(toBottom).observe(this.$el, { childList: true, subtree: true })
        },
    }))

    Alpine.data('assistantComposer', () => ({
        grow() {
            const el = this.$el
            el.style.height = 'auto'
            el.style.height = Math.min(el.scrollHeight, 160) + 'px'
        },
        key(event) {
            if (event.isComposing) return
            const el = this.$el
            if (event.ctrlKey || event.metaKey) {
                // Ctrl+Enter inserts nothing in a textarea by default.
                event.preventDefault()
                el.setRangeText('\n', el.selectionStart, el.selectionEnd, 'end')
                el.dispatchEvent(new Event('input'))
            } else if (! event.shiftKey) {
                event.preventDefault()
                if (el.value.trim() !== '') el.form.requestSubmit()
            }
        },
    }))

    Alpine.data('assistantVoice', () => ({
        rec: null,
        chunks: [],
        state: 'idle', // idle | recording | busy
        timer: null,

        async toWav(blob) {
            const ctx = new (window.AudioContext || window.webkitAudioContext)()
            const audio = await ctx.decodeAudioData(await blob.arrayBuffer())
            ctx.close()
            const rate = 16000
            const off = new OfflineAudioContext(1, Math.max(1, Math.ceil(audio.duration * rate)), rate)
            const src = off.createBufferSource()
            src.buffer = audio
            src.connect(off.destination)
            src.start()
            const pcm = (await off.startRendering()).getChannelData(0)
            const view = new DataView(new ArrayBuffer(44 + pcm.length * 2))
            const str = (o, s) => { for (let i = 0; i < s.length; i++) view.setUint8(o + i, s.charCodeAt(i)) }
            str(0, 'RIFF'); view.setUint32(4, 36 + pcm.length * 2, true); str(8, 'WAVE')
            str(12, 'fmt '); view.setUint32(16, 16, true); view.setUint16(20, 1, true); view.setUint16(22, 1, true)
            view.setUint32(24, rate, true); view.setUint32(28, rate * 2, true); view.setUint16(32, 2, true); view.setUint16(34, 16, true)
            str(36, 'data'); view.setUint32(40, pcm.length * 2, true)
            for (let i = 0; i < pcm.length; i++) {
                const s = Math.max(-1, Math.min(1, pcm[i]))
                view.setInt16(44 + i * 2, s < 0 ? s * 0x8000 : s * 0x7fff, true)
            }
            return new File([view], 'voice.wav', { type: 'audio/wav' })
        },

        async toggle() {
            if (this.state === 'recording') { this.rec.stop(); return }
            if (this.state === 'busy') return
            if (! navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                alert('این مرورگر ضبط صدا را پشتیبانی نمی‌کند.')
                return
            }

            let stream
            try {
                stream = await navigator.mediaDevices.getUserMedia({ audio: true })
            } catch (e) {
                alert('دسترسی به میکروفون داده نشد. از تنظیمات مرورگر اجازه‌ی میکروفون را بده.')
                return
            }

            const type = ['audio/webm', 'audio/mp4', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported(t)) || ''
            this.rec = new MediaRecorder(stream, type ? { mimeType: type } : {})
            this.chunks = []
            this.rec.ondataavailable = (e) => { if (e.data.size) this.chunks.push(e.data) }
            this.rec.onstop = async () => {
                clearTimeout(this.timer)
                stream.getTracks().forEach((t) => t.stop())
                const mime = this.rec.mimeType || 'audio/webm'
                const recorded = new Blob(this.chunks, { type: mime })
                if (recorded.size < 1000) { this.state = 'idle'; return }
                this.state = 'busy'

                let file
                try {
                    file = await this.toWav(recorded)
                } catch (e) {
                    // Decoding failed: send the original and let the server try.
                    const ext = mime.includes('mp4') ? 'm4a' : (mime.includes('ogg') ? 'ogg' : 'webm')
                    file = new File([recorded], 'voice.' + ext, { type: mime })
                }

                this.$wire.upload('voice', file,
                    () => this.$wire.transcribeVoice().finally(() => {
                        this.state = 'idle'
                        this.$root.closest('form')?.querySelector('textarea')?.focus()
                    }),
                    () => { this.state = 'idle'; alert('ارسال صدا ناموفق بود؛ دوباره امتحان کن.') })
            }

            this.rec.start()
            this.state = 'recording'
            this.timer = setTimeout(() => this.rec?.state === 'recording' && this.rec.stop(), 120000)
        },
    }))
})
