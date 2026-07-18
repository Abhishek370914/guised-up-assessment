import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  FlatList,
  TextInput,
  TouchableOpacity,
  ActivityIndicator,
  StyleSheet,
  SafeAreaView,
} from 'react-native';

const API_BASE = 'http://127.0.0.1:8000/api';
const AUTH_TOKEN = '1|LYAVQAXIgwTbh2cFWl9B9YTPvm3Fvx386xuDl28Hc79ff895';

function timeAgo(dateString) {
  const seconds = Math.floor((new Date() - new Date(dateString)) / 1000);
  if (seconds < 60) return `${seconds}s ago`;
  const minutes = Math.floor(seconds / 60);
  if (minutes < 60) return `${minutes}m ago`;
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return `${hours}h ago`;
  const days = Math.floor(hours / 24);
  return `${days}d ago`;
}

function PostCard({ post, onReact }) {
  return (
    <View style={styles.card}>
      <View style={styles.cardHeader}>
        <View style={styles.avatar}>
          <Text style={styles.avatarText}>
            {post.user?.name?.charAt(0) || '?'}
          </Text>
        </View>
        <View style={styles.headerText}>
          <Text style={styles.username}>{post.user?.name || 'Unknown'}</Text>
          <Text style={styles.timeAgo}>{timeAgo(post.created_at)}</Text>
        </View>
      </View>
      <Text style={styles.postText}>{post.text_content}</Text>
      <TouchableOpacity style={styles.reactionButton} onPress={() => onReact(post.id)}>
        <Text style={styles.reactionText}>♡ React</Text>
      </TouchableOpacity>
    </View>
  );
}

export default function FeedScreen() {
  const [posts, setPosts] = useState([]);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState(null);
  const [searchQuery, setSearchQuery] = useState('');
  const [searchResults, setSearchResults] = useState(null);
  const [searching, setSearching] = useState(false);

  const fetchFeed = useCallback(async (pageNum = 1, append = false) => {
    try {
      if (append) setLoadingMore(true);
      else setLoading(true);
      setError(null);

      const response = await fetch(`${API_BASE}/feed?page=${pageNum}`, {
        headers: { Authorization: `Bearer ${AUTH_TOKEN}` },
      });

      if (!response.ok) throw new Error('Failed to load feed');
      const json = await response.json();

      setPosts(prev => (append ? [...prev, ...json.data] : json.data));
      setPage(pageNum);
    } catch (e) {
      setError(e.message);
    } finally {
      setLoading(false);
      setLoadingMore(false);
    }
  }, []);

  useEffect(() => {
    fetchFeed(1);
  }, [fetchFeed]);

  const handleLoadMore = () => {
    if (!loadingMore && !searchResults) {
      fetchFeed(page + 1, true);
    }
  };

  const handleSearch = async (text) => {
    setSearchQuery(text);
    if (!text.trim()) {
      setSearchResults(null);
      return;
    }
    setSearching(true);
    try {
      const response = await fetch(`${API_BASE}/search?q=${encodeURIComponent(text)}`, {
        headers: { Authorization: `Bearer ${AUTH_TOKEN}` },
      });
      const json = await response.json();
      setSearchResults(json.data);
    } catch (e) {
      setSearchResults([]);
    } finally {
      setSearching(false);
    }
  };

  const handleReact = async (postId) => {
    try {
      await fetch(`${API_BASE}/interactions`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${AUTH_TOKEN}`,
        },
        body: JSON.stringify({ post_id: postId, type: 'reaction' }),
      });
    } catch (e) {}
  };

  const displayData = searchResults !== null ? searchResults : posts;

  if (loading) {
    return (
      <SafeAreaView style={styles.centered}>
        <ActivityIndicator size="large" color="#5B4FE9" />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.searchBar}>
        <TextInput
          style={styles.searchInput}
          placeholder="Search: funny travel stories from last week..."
          placeholderTextColor="#999"
          value={searchQuery}
          onChangeText={handleSearch}
        />
        {searching && <ActivityIndicator size="small" color="#5B4FE9" />}
      </View>

      {error ? (
        <View style={styles.centered}>
          <Text style={styles.errorText}>{error}</Text>
          <TouchableOpacity onPress={() => fetchFeed(1)} style={styles.retryButton}>
            <Text style={styles.retryText}>Retry</Text>
          </TouchableOpacity>
        </View>
      ) : displayData.length === 0 ? (
        <View style={styles.centered}>
          <Text style={styles.emptyText}>
            {searchResults !== null ? 'No results found' : 'No posts yet'}
          </Text>
        </View>
      ) : (
        <FlatList
          data={displayData}
          keyExtractor={(item) => String(item.id)}
          renderItem={({ item }) => <PostCard post={item} onReact={handleReact} />}
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.3}
          ListFooterComponent={
            loadingMore ? <ActivityIndicator style={{ marginVertical: 16 }} /> : null
          }
          contentContainerStyle={styles.listContent}
        />
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#F7F7FA' },
  centered: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 24 },
  searchBar: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 10,
    backgroundColor: '#FFFFFF',
    borderBottomWidth: 1,
    borderBottomColor: '#EAEAEA',
  },
  searchInput: { flex: 1, fontSize: 15, paddingVertical: 8, color: '#1A1A1A' },
  listContent: { padding: 12 },
  card: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 16,
    marginBottom: 12,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 1 },
    shadowOpacity: 0.05,
    shadowRadius: 4,
    elevation: 2,
  },
  cardHeader: { flexDirection: 'row', alignItems: 'center', marginBottom: 10 },
  avatar: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#5B4FE9',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },
  avatarText: { color: '#FFFFFF', fontWeight: '600', fontSize: 16 },
  headerText: { flex: 1 },
  username: { fontWeight: '600', fontSize: 15, color: '#1A1A1A' },
  timeAgo: { fontSize: 12, color: '#999', marginTop: 1 },
  postText: { fontSize: 15, color: '#333', lineHeight: 21, marginBottom: 12 },
  reactionButton: { alignSelf: 'flex-start' },
  reactionText: { color: '#5B4FE9', fontSize: 14, fontWeight: '500' },
  errorText: { color: '#D32F2F', fontSize: 15, marginBottom: 12 },
  retryButton: { backgroundColor: '#5B4FE9', paddingHorizontal: 20, paddingVertical: 10, borderRadius: 8 },
  retryText: { color: '#FFF', fontWeight: '600' },
  emptyText: { color: '#999', fontSize: 15 },
});
