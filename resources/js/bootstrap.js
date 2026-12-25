/**
 * Laravel Echo + Reverb setup for real-time chat.
 * Echo only boots when VITE_REVERB_APP_KEY is available at build time;
 * without it the chat falls back to normal HTTP requests.
 */
import './echo';
