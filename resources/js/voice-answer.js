const MAX_SECONDS = 90;

/** Speech stays clear at this rate, and 90 seconds are about 400 KB. */
const BITS_PER_SECOND = 32_000;

/**
 * Records an answer, uploads it and asks the server for the transcript.
 * Typing always keeps working, whatever goes wrong here.
 */
export default () => {
    // Kept outside the reactive state, because browser objects do not work through Alpine's proxies.
    let recorder = null;
    let timer = null;
    let discarded = false;

    return {
        state: 'idle', // idle, starting, recording or sending
        failure: null, // null, microphone or upload
        seconds: 0,
        supported: Boolean(window.MediaRecorder && navigator.mediaDevices?.getUserMedia),

        async start() {
            this.state = 'starting';
            this.failure = null;

            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.record(stream);
            } catch {
                this.state = 'idle';
                this.failure = 'microphone';
            }
        },

        record(stream) {
            const parts = [];

            recorder = new MediaRecorder(stream, { audioBitsPerSecond: BITS_PER_SECOND });
            recorder.ondataavailable = (event) => parts.push(event.data);
            recorder.onstop = () => {
                clearInterval(timer);
                stream.getTracks().forEach((track) => track.stop());

                if (!discarded) {
                    this.send(new File(parts, 'answer', { type: recorder.mimeType }));
                }
            };
            recorder.start();

            this.state = 'recording';
            this.seconds = 0;
            timer = setInterval(() => {
                this.seconds++;

                if (this.seconds >= MAX_SECONDS) {
                    this.stop();
                }
            }, 1000);
        },

        stop() {
            if (recorder?.state === 'recording') {
                recorder.stop();
            }
        },

        send(file) {
            this.state = 'sending';

            this.$wire.upload(
                'recording',
                file,
                () => this.$wire.transcribe().finally(() => (this.state = 'idle')),
                () => {
                    this.state = 'idle';
                    this.failure = 'upload';
                },
            );
        },

        clock(seconds) {
            return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
        },

        /** Alpine calls this when the learner leaves the question. */
        destroy() {
            discarded = true;
            this.stop();
        },
    };
};
