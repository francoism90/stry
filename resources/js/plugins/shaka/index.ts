import type { Playlist } from '@/types'
import type shaka from 'shaka-player/dist/shaka-player.ui'
import { registerLucideIcons } from './icons'

let instance: typeof shaka | undefined

export async function loadShaka(): Promise<typeof shaka> {
  if (!instance) {
    const [mod, seekRewindMod, seekForwardMod, upNextMod] = await Promise.all([
      import('shaka-player/dist/shaka-player.ui'),
      import('./SeekRewind') as Promise<{
        SeekRewind: new (parent: HTMLElement, controls: shaka.ui.Controls) => shaka.ui.Element
      }>,
      import('./SeekForward') as Promise<{
        SeekForward: new (parent: HTMLElement, controls: shaka.ui.Controls) => shaka.ui.Element
      }>,
      import('./UpNext') as Promise<{
        UpNext: new (parent: HTMLElement, controls: shaka.ui.Controls) => shaka.ui.Element
      }>,
    ])

    instance = mod.default as unknown as typeof shaka

    instance.polyfill.installAll()

    registerLucideIcons(instance)

    instance.ui.Controls.registerElement('seek_rewind', {
      create: (parent: HTMLElement, controls: shaka.ui.Controls) => new seekRewindMod.SeekRewind(parent, controls),
    })

    instance.ui.Controls.registerElement('seek_forward', {
      create: (parent: HTMLElement, controls: shaka.ui.Controls) => new seekForwardMod.SeekForward(parent, controls),
    })

    instance.ui.Controls.registerElement('up_next', {
      create: (parent: HTMLElement, controls: shaka.ui.Controls) => new upNextMod.UpNext(parent, controls),
    })

    guardWindowKeyboardShortcuts()
  }

  return instance
}

// Registered before the UI overlay so this runs first: stops Shaka's window-level keydown
// shortcuts (enableKeyboardPlaybackControlsInWindow) from firing while the user is typing elsewhere.
function guardWindowKeyboardShortcuts(): void {
  window.addEventListener('keydown', (event) => {
    const target = event.target as HTMLElement | null
    const isEditable = target?.tagName === 'INPUT' || target?.tagName === 'TEXTAREA' || target?.isContentEditable

    if (isEditable) {
      event.stopImmediatePropagation()
    }
  })
}

export function getShaka(): typeof shaka | undefined {
  return instance
}

// shaka.util.Error doesn't extend Error, so it's checked first. Shaka reports every HTTP failure
// (a 404 manifest, a 403 segment) as RECOVERABLE, but only retries them for live streams: on VOD
// playback stops unless Shaka switched to another stream and marked the error as handled.
export function isCriticalError(error: shaka.util.Error | Error, isLive = false): boolean {
  const ShakaError = instance?.util.Error

  if (ShakaError && error instanceof ShakaError) {
    if (error.code === ShakaError.Code.LOAD_INTERRUPTED) {
      return false
    }

    if (error.severity === ShakaError.Severity.CRITICAL) {
      return true
    }

    return !isLive && !error.handled && error.category === ShakaError.Category.NETWORK
  }

  return error instanceof Error
}

// A rejected player.load() always leaves nothing playing, whatever its severity, unless a newer
// load() interrupted it.
export function isLoadInterrupted(error: shaka.util.Error | Error): boolean {
  const ShakaError = instance?.util.Error

  return ShakaError !== undefined && error instanceof ShakaError && error.code === ShakaError.Code.LOAD_INTERRUPTED
}

// Chrome reports a false positive for canPlayType('application/vnd.apple.mpegurl') without
// actually having a native HLS demuxer, so this also requires the Apple vendor string.
export function supportsNativeHls(mediaElement: HTMLMediaElement): boolean {
  return navigator.vendor.includes('Apple') && mediaElement.canPlayType('application/vnd.apple.mpegurl') !== ''
}

// Prefers the HLS master playlist on platforms with native HLS support (paired with
// `preferNativeHls` in the player config), DASH everywhere else.
export function resolveAssetUri(playlist: Playlist, mediaElement: HTMLMediaElement | null): string | null {
  if (mediaElement && playlist.asset_hls && supportsNativeHls(mediaElement)) {
    return playlist.asset_hls
  }

  return playlist.asset
}

export function configureOverlay(overlay: shaka.ui.Overlay): void {
  overlay.configure({
    doubleClickForFullscreen: false,
    singleClickForPlayAndPause: false,
    enableFullscreenOnRotation: true,
    forceLandscapeOnFullscreen: true,
    enableKeyboardPlaybackControlsInWindow: true,
    keyboardSeekDistance: 10,
    keyboardLargeSeekDistance: 30,
    seekOnTaps: true,
    bigButtons: [],
    seekBarColors: {
      base: 'rgba(255, 255, 255, 0.3)',
      buffered: 'rgba(255, 255, 255, 0.35)',
      played: 'var(--ui-primary)',
      chapters: 'rgba(255, 255, 255, 0.7)',
    },
    controlPanelElements: [
      'play_pause',
      'mute',
      'up_next',
      'seek_rewind',
      'seek_forward',
      'time_and_duration',
      'spacer',
      'captions',
      'cast',
      'overflow_menu',
      'fullscreen',
    ],
  })
}
